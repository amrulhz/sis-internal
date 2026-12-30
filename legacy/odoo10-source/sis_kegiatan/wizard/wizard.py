
from odoo import models, fields, api
import requests
import json
from datetime import datetime, date, timedelta, time
import base64
from odoo import models, fields, api, exceptions, _
from odoo.tools import DEFAULT_SERVER_DATETIME_FORMAT
from odoo.exceptions import ValidationError
import xlrd
import base64
import logging
_logger = logging.getLogger(__name__)

class Wizard(models.TransientModel):
    _name = 'sis.kegiatan.wizard'

    name = fields.Char(string="Nama", track_visibility='onchange')

    @api.multi
    def update_kehadiran(self):
        invalid = ''
        batas_telat = 21  # dalam menit
        active_ids = self._context.get('active_ids')
        today = date.today().strftime("%Y-%m-%d 00:00:00")
        current = (datetime.now() + timedelta(hours=7))  # ditambah 7 karena timezone server gmt +7
        current_time = current.strftime('%H:%M:%S')
        for active_id in active_ids:
            pesertas = self.env['sis.kegiatan.peserta'].browse(active_id)
            for peserta in pesertas:
                if peserta.metode_uji == 'E-Test': # pengecekan hanya untuk metode uji etest
                    tanggal_uji = peserta.kegiatan.tanggal_uji
                    waktu_uji_mulai = peserta.sesi.waktu_uji_mulai
                    waktu_ujian = (current.replace(hour=0, minute=batas_telat, second=0) + timedelta(hours=waktu_uji_mulai)).strftime('%H:%M:%S')
                    if tanggal_uji == today:
                        if waktu_ujian < current_time:  # ujian sudah lewat 20 menit
                            invalid = invalid + ' \n - ' + peserta.nama_peserta
                        else:
                            peserta.write({'state': 'attend'})
                    elif tanggal_uji < today:  # lewat tanggal ujian
                        invalid = invalid + ' \n - ' + peserta.nama_peserta
                    else:  # ujian belum dimulai
                        peserta.write({'state': 'attend'})
                else:
                    peserta.write({'state': 'attend'})

        if invalid:
            error = '''Peserta berikut gagal diupdate dikarenakan ujian sudah mulai lebih dari 20 menit: ''' + invalid
            raise exceptions.Warning(error)

    @api.multi
    def batal_kehadiran(self):
        active_ids = self._context.get('active_ids')
        for active_id in active_ids:
            pesertas = self.env['sis.kegiatan.peserta'].browse(active_id)
            for peserta in pesertas:
                peserta.write({'state': 'absence'})

    @api.multi
    def update_disetujui(self):
        active_ids = self._context.get('active_ids')
        for active_id in active_ids:
            pesertas = self.env['sis.kegiatan.peserta'].browse(active_id)
            for peserta in pesertas:
                if peserta.state != 'approved':
                    peserta.write({'state': 'approved','approved_by': 'lspp'})

                    year = str(datetime.now().year)
                    month = str(datetime.now().month)
                    no_urut = 1
                    sequences = self.env['sis.kegiatan.penegasan.sequence'].search([('tahun', '=', year)])
                    if sequences:
                        for sequence in sequences:
                            no_urut = sequence.no_urut + 1
                            sequence.write({'no_urut': no_urut})
                    else:
                        self.env['sis.kegiatan.penegasan.sequence'].create({'tahun': year, 'no_urut': 1})

                    no_urut = str(no_urut).zfill(4)

                    local_context = self.env.context.copy()

                    if peserta.metode_uji == 'E-Test':
                        petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara online. Mohon saudara/i dapat membawa laptop/notebook.'
                    elif peserta.metode_uji == 'Tertulis':
                        petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara tertulis. Alat tulis akan disediakan oleh panitia penyelenggara.'
                    elif peserta.metode_uji == 'Wawancara':
                        petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara wawancara.'
                    else:
                        petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara online/tertulis dan alat tulis/komputer akan disediakan oleh panitia penyelenggara.'

                    local_context.update({
                        'email_peserta': peserta.peserta.email,
                        'nama_peserta': peserta.peserta.name,
                        'nia_peserta': peserta.peserta.nia,
                        'current_date': date.today().strftime('%d %B %Y'),
                        'no_surat': no_urut + '/LSPP/UK/' + month + '/' + year,
                        'tanggal_uji': peserta.kegiatan.tanggal_uji,
                        'institusi': peserta.institusi2.name,
                        'kota': peserta.kegiatan.kota.name,
                        'tuk': peserta.kegiatan.tuk.name,
                        'waktu_registrasi_onsite': peserta.sesi.waktu_registrasi_onsite,
                        'tuk_tz': peserta.kegiatan.tuk.zona_waktu,
                        'waktu_uji_mulai': '{0:02.0f}:{1:02.0f}'.format(*divmod(float(peserta.sesi.waktu_uji_mulai) * 60, 60)),
                        'waktu_uji_akhir': '{0:02.0f}:{1:02.0f}'.format(*divmod(float(peserta.sesi.waktu_uji_akhir) * 60, 60)),
                        'bidang_uji': peserta.bidang_uji.name,
                        'petunjuk_ujian': petunjuk_ujian,
                        'bidang_uji_level': peserta.bidang_uji_level
                    })
                    # for email template - end

                    # Email Surat Penegasan ke Peserta saat ini, hanya dikirim apabila pembayarannya Pribadi
                    if peserta.tipe_pembayaran == 'pribadi':
                        template = self.env.ref('sis_kegiatan.email_surat_penegasan_template')
                        template.with_context(local_context).send_mail(peserta.kegiatan.id, force_send=True)

class PenegasanPicWizard(models.TransientModel):
    _name = 'sis.kegiatan.penegasan.pic.wizard'

    def _default_kegiatan_id(self):
        kegiatan_id = ''
        active_ids = self._context.get('active_ids')
        if active_ids:
            for active_id in active_ids:
                pesertas = self.env['sis.kegiatan.peserta'].browse(active_id)
                for peserta in pesertas:
                    kegiatan_id = peserta.kegiatan.id
        return kegiatan_id

    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", default=_default_kegiatan_id, track_visibility='onchange')
    kegiatan_id = fields.Many2one('sis.kegiatan', string="Kegiatan", readonly=True, default=_default_kegiatan_id, track_visibility='onchange')
    sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", track_visibility='onchange', required=True)
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", ondelete='restrict', track_visibility='onchange', required=True)
    metode_uji = fields.Many2one('sis.md.metode_uji', string="Metode Uji", track_visibility='onchange', required=True)
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", track_visibility='onchange', domain="[('active','=',True)]", required=True)
    pic = fields.Many2one('sis.kontak.pic_institusi', string="PIC", track_visibility='onchange', required=True)

    @api.onchange('sesi')
    def _onchange_sesi(self):
        if self.kegiatan_id:
            bidang_uji = []
            skemas = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', self.kegiatan_id.id)])
            for skema in skemas:
                bidang_uji.append(skema.bidang_uji.id)

            institusi = []
            pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.kegiatan_id.id)])
            for peserta in pesertas:
                # sebelumnya adalah dicari berdasarkan institusi asesi, diubah menjadi institusi yang mendaftarkan asesi
                # institusi.append(peserta.institusi2.id)
                institusi.append(peserta.registered_by.id)
            return {'domain': {'institusi': [('id', 'in', list(set(institusi)))], 'bidang_uji': [('id', 'in', list(set(bidang_uji)))]}}
        else:
            return {'domain': {'institusi': [], 'bidang_uji': []}}

    @api.onchange('institusi')
    def _onchange_institusi(self):
        if self.institusi:
            return {'domain': {'pic': [('institusi', '=', self.institusi.id)]}}
        else:
            return {'domain': {'pic': []}}

    @api.multi
    def penegasan_pic_action(self):
        # for attachment - start
        kegiatans = self.env['sis.kegiatan'].search([('id', '=', self.kegiatan.id)])
        kegiatan = self.env['sis.kegiatan'].search([('id', '=', self.kegiatan.id)])
        skema = self.env['sis.kegiatan.skema_sertifikasi'].search([('kegiatan', '=', self.kegiatan.id), ('bidang_uji', '=', self.bidang_uji.id)], limit=1)
        data_peserta = []
        active_ids = self._context.get('active_ids')
        pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.kegiatan.id), ('sesi', '=', self.sesi.id), ('id', 'in', active_ids), ('state', '=', 'approved'), ('bidang_uji', '=', self.bidang_uji.id),('registered_by', '=', self.institusi.id)],order="skema_prioritas asc,nama_peserta asc")
        for peserta in pesertas:
            data_peserta.append(peserta)

        data = {
            "peserta": data_peserta,
            "kegiatan": kegiatan,
            "skema": skema
        }
        # for attachment

        # for email template - start
        for kegiatan in kegiatans:
            year = str(datetime.now().year)
            month = str(datetime.now().month)
            #no = str(self.sesi.id)
            #no = no.zfill(4) no = str(3773)
            no_urut = 1
            sequences = self.env['sis.kegiatan.penegasan.sequence'].search([('tahun', '=', year)])
            if sequences:
                for sequence in sequences:
                    no_urut = sequence.no_urut + 1
                    sequence.write({'no_urut': no_urut})
            else:
                self.env['sis.kegiatan.penegasan.sequence'].create({'tahun': year, 'no_urut': 1})

            no_urut = str(no_urut).zfill(4)

            local_context = self.env.context.copy()

            if self.metode_uji.code == 'ETS':
                petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara online. Mohon saudara/i dapat membawa laptop/notebook.'
            elif self.metode_uji.code == 'TLS':
                petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara tertulis. Alat tulis akan disediakan oleh panitia penyelenggara.'
            elif self.metode_uji.code == 'WCR':
                petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara wawancara.'
            else:
                petunjuk_ujian = 'Metodologi uji kompetensi akan dilakukan secara online/tertulis dan alat tulis/komputer akan disediakan oleh panitia penyelenggara.'

            invoice = self.env['sis.invoice']
            current_date = invoice._mapping_local_month(date.today().strftime('%d %B %Y'))

            local_context.update({
                'pic_email': self.pic.email,
                'current_date': current_date,
                'no_surat': no_urut + '/LSPP/UK/' + month + '/' + year,
                'penegasan_street': self.pic.street_affirmation,
                'penegasan_street2': self.pic.street2_affirmation,
                'penegasan_city': self.pic.city_affirmation.name,
                'penegasan_state': self.pic.state_affirmation.name,
                'penegasan_country': self.pic.country_affirmation.name,
                'tanggal_uji': kegiatan.tanggal_uji,
                'institusi': self.institusi.name,
                'institusi_street': self.institusi.street,
                'institusi_street2': self.institusi.street2,
                'institusi_zip': self.institusi.zip,
                'institusi_city': self.institusi.city.name,
                'institusi_state': self.institusi.state.name,
                'pic': self.pic.name,
                'kota': kegiatan.kota.name,
                'tuk': kegiatan.tuk.name,
                'waktu_registrasi_onsite': self.sesi.waktu_registrasi_onsite,
                'tuk_tz': kegiatan.tuk.zona_waktu,
                'waktu_uji_mulai': '{0:02.0f}:{1:02.0f}'.format(*divmod(float(self.sesi.waktu_uji_mulai) * 60, 60)),
                'waktu_uji_akhir': '{0:02.0f}:{1:02.0f}'.format(*divmod(float(self.sesi.waktu_uji_akhir) * 60, 60)),
                'bidang_uji': self.bidang_uji.name,
                'petunjuk_ujian': petunjuk_ujian
            })
        # for email template - end

        pdf = self.env['report'].sudo().get_pdf([self.id], 'sis_kegiatan.report_penegasan_list_peserta', data=data)
        attachment = {
            'name': 'list_peserta_attachment',
            'datas': base64.encodestring(pdf),
            'datas_fname': 'list_peserta.pdf',
            'res_model': 'sis.kegiatan',
            'res_id': self.kegiatan.id,
            'mimetype': 'application/x-pdf'
        }
        attach = self.env['ir.attachment'].create(attachment)
        template = self.env.ref('sis_kegiatan.email_surat_penegasan_pic_template')
        template.attachment_ids = [(4, attach.id)]  # link attachment
        template.with_context(local_context).send_mail(self.kegiatan.id, force_send=True)
        template.attachment_ids = [(3, attach.id)]  # unlink attachment


class PenegasanAssessmentWizard(models.TransientModel):
    _name = 'sis.kegiatan.penegasan.assessment.wizard'

    def _mapping_local_month(self, local_date):
        local_date = str(local_date).replace("January", "Januari")
        local_date = str(local_date).replace("February", "Februari")
        local_date = str(local_date).replace("March", "Maret")
        local_date = str(local_date).replace("May", "Mei")
        local_date = str(local_date).replace("June", "Juni")
        local_date = str(local_date).replace("July", "Juli")
        local_date = str(local_date).replace("August", "Agustus")
        local_date = str(local_date).replace("October", "Oktober")
        local_date = str(local_date).replace("December", "Desember")
        return local_date

    def terbilang_(self, n):
        satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas']
        if n >= 0 and n <= 11:
            hasil = [satuan[n]]
        elif n >= 12 and n <= 19:
            hasil = self.terbilang_(n % 10) + ['Belas']
        elif n >= 20 and n <= 99:
            hasil = self.terbilang_(n / 10) + ['Puluh'] + self.terbilang_(n % 10)
        elif n >= 100 and n <= 199:
            hasil = ['Seratus'] + self.terbilang_(n - 100)
        elif n >= 200 and n <= 999:
            hasil = self.terbilang_(n / 100) + ['Ratus'] + self.terbilang_(n % 100)
        else:
            hasil = self.terbilang_(n / 1000000000) + ['Milyar'] + self.terbilang_(n % 100000000)
        return hasil

    def _generate_terbilang(self, n):
        if n == 0:
            return 'nol'
        t = self.terbilang_(n)
        while '' in t:
            t.remove('')
        return ' '.join(t)

    @api.multi
    def send_email_assessment(self):
        active_ids = self._context.get('active_ids')
        for active_id in active_ids:
            self._send_email_assessment_action(active_id, 'asesor_1')
            self._send_email_assessment_action(active_id, 'asesor_2')
            self._send_email_assessment_action(active_id, 'expert')

    @api.multi
    def _send_email_assessment_action(self, active_id, type):
        # sql = '''
        #     select partner.name as name FROM sis_kegiatan_peserta peserta
        #     LEFT JOIN sis_kontak_partner partner ON partner.id = peserta.asesor_1
        #     WHERE kegiatan = ''' + active_id + ''' GROUP BY partner.name
        # '''
        sql = '''select ''' + str(type) + ''' FROM sis_kegiatan_peserta WHERE kegiatan = ''' + str(active_id) + ''' AND ''' + str(type) + ''' is not null GROUP BY ''' + str(type)
        self._cr.execute(sql)
        for k in self._cr.dictfetchall():
            name = bidang_uji_level = meet_url = meet_description = tuk = ''
            #peserta_list = 'Nama: '
            #sesi_list = 'Sesi: '
            sesi_list = []
            peserta_list = []
            total_peserta = 0
            no_peserta = no_sesi = 1
            no_surat = self.env['ir.sequence'].next_by_code('sis.kegiatan.penegasan.assessment.no_seq')

            if type == 'expert':
                user_type_name = 'TENAGA AHLI'
            else:
                user_type_name = 'ASESOR'

                # detail kegiatan
            kegiatans = self.env['sis.kegiatan'].search([('id', '=', active_id)])
            for kegiatan in kegiatans:
                tanggal_uji = kegiatan.tanggal_uji
                tuk = kegiatan.tuk.name
                # detail sesi
                for sesi in kegiatan.sesi_kegiatans:
                    #sesi_list = sesi_list + '<br />' + str(no_sesi) + '. Pkl. ' + str(
                    #    '{0:02.0f}:{1:02.0f}'.format(*divmod(float(sesi.waktu_uji_mulai) * 60, 60))) + ' s/d ' + str('{0:02.0f}:{1:02.0f}'.format(*divmod(float(sesi.waktu_uji_akhir) * 60, 60))) + ' ' + kegiatan.tuk.zona_waktu
                    sesi_option = str(no_sesi) + '. Pkl. ' + str(
                        '{0:02.0f}:{1:02.0f}'.format(*divmod(float(sesi.waktu_uji_mulai) * 60, 60))) + ' s/d ' + str('{0:02.0f}:{1:02.0f}'.format(*divmod(float(sesi.waktu_uji_akhir) * 60, 60))) + ' ' + kegiatan.tuk.zona_waktu
                    no_sesi = no_sesi + 1
                    sesi_list.append(sesi_option)

            # detail peserta
            if type == 'asesor_1':
                pesertas = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', active_id), ('asesor_1.id', '=', k.get('asesor_1')),
                    ('state', 'in', ['approved', 'attend'])
                ])
            elif type == 'asesor_2':
                pesertas = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', active_id), ('asesor_2.id', '=', k.get('asesor_2')),
                    ('state', 'in', ['approved', 'attend'])
                ])
            else:
                pesertas = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', active_id), ('expert.id', '=', k.get('expert')),
                    ('state', 'in', ['approved', 'attend'])
                ])

            for peserta in pesertas:
                total_peserta = total_peserta + 1
                name = peserta.asesor_1.name
                bidang_uji_level = peserta.bidang_uji_level
                meet_url = peserta.meet_url
                meet_description = peserta.meet_description
                peserta_content = str(no_peserta) + '. ' + str(peserta.peserta.name)
                no_peserta = no_peserta + 1
                peserta_list.append(peserta_content)

            content = {
                'user_type': user_type_name or '',
                'no_surat': no_surat or '',
                'name': name or '',
                'sesi': sesi_list or '',
                'peserta': peserta_list or '',
                'tuk': tuk,
                'bidang_uji_level': bidang_uji_level or '',
                'meet_url': meet_url or '',
                'meet_description': meet_description or '',
                'current_date': self._mapping_local_month(date.today().strftime('%d %B %Y')),
                'tanggal_uji': self._mapping_local_month(datetime.strptime(tanggal_uji, DEFAULT_SERVER_DATETIME_FORMAT).strftime('%d %B %Y')),
                'total_peserta': total_peserta or 0,
                'total_peserta_terbilang': self._generate_terbilang(total_peserta) or ''
            }
            print (content)
            local_context = self.env.context.copy()
            local_context.update(content)
            template = self.env.ref('sis_kegiatan.email_surat_penegasan_assessment_template')
            template.with_context(local_context).send_mail(active_id, force_send=True)

class UpdateDetailPesertaKegiatanWizard(models.TransientModel):
    _name = 'sis.kegiatan.update.detail.peserta.kegiatan.wizard'

    def _default_kegiatan_id(self):
        kegiatan_id = ''
        active_ids = self._context.get('active_ids')
        if active_ids:
            for active_id in active_ids:
                kegiatan_id = active_id
        return kegiatan_id

    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", default=_default_kegiatan_id, track_visibility='onchange')
    kegiatan_id = fields.Many2one('sis.kegiatan', string="Kegiatan", readonly=True, default=_default_kegiatan_id, track_visibility='onchange')
    xls_file = fields.Binary('File', required=True)
    filename = fields.Char()

    @api.constrains('filename')
    def _check_filename(self):
        if self.xls_file:
            if not self.filename:
                raise ValidationError(_("Tidak ada file yang di pilih"))
            else:
                # Check the file's extension
                tmp = self.filename.split('.')
                ext = tmp[len(tmp) - 1]
                if ext == 'xls' or ext == 'xlsx':
                    return True
                else:
                    raise ValidationError(_("Harap pilih file dengan format xls atau xlsx"))

    @api.multi
    def update_peserta_kegiatan_action(self):
        #kegiatans = self.env['sis.kegiatan'].search([('id', '=', self.kegiatan.id)])
        kegiatan = self.env['sis.kegiatan'].search([('id', '=', self.kegiatan.id)])

        wb = xlrd.open_workbook(file_contents=base64.standard_b64decode(self.xls_file))
        for sheet in wb.sheets():
            row_count = 1
            for row in range(sheet.nrows):
                if row_count > 1:
                    if sheet.cell(row, 3).value != '':
                        #nama_sesi = sheet.cell(row, 1).value.encode('ascii', 'ignore')
                        nia = str(int(sheet.cell(row, 3).value))
                        nia = nia.encode('ascii', 'ignore')
                        bidang_uji_level = sheet.cell(row, 5).value.encode('ascii', 'ignore')
                        _logger.debug(self.kegiatan.id)
                        _logger.debug(nia)
                        peserta = self.env['sis.kegiatan.peserta'].search([
                            ('kegiatan', '=', self.kegiatan.id), ('nia', '=', nia)
                        ])

                        for val in peserta:
                            _logger.debug(val)
                            if sheet.cell(row, 2).value:
                                val.write({'tipe_pembayaran': sheet.cell(row, 6).value.lower()})
                            if sheet.cell(row, 9).value:
                                print(sheet.cell(row, 9).value)
                                asesor = self.env['sis.kontak.partner'].search([
                                    ('no_met', '=', sheet.cell(row, 9).value.encode('ascii', 'ignore'))
                                ])
                                for a in asesor:
                                    val.write({'asesor_1': a.id})
                                    # update hasil uji
                                    hasil_uji = self.env['sis.test.hasil_uji'].search([
                                        ('kegiatan', '=', self.kegiatan.id), ('peserta_uji', '=', val.peserta.id),
                                        ('skema_sertifikasi', '=', val.skema.id)
                                    ])
                                    for hu in hasil_uji:
                                        hu.write({'asesor1': a.id})
                            if sheet.cell(row, 10).value:
                                val.write({'meet_url': sheet.cell(row, 10).value})


                        #for col in range(sheet.ncols):
                        #    print(sheet.cell(row, col).value)
                row_count = row_count + 1