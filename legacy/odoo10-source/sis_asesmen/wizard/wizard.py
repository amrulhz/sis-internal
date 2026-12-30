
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

class AsesmenCreateKegiatanWizard(models.TransientModel):
    _name = 'sis.asesmen.create_kegiatan.wizard'

    name = fields.Char(string="Nama", track_visibility='onchange')

    @api.multi
    def create_kegiatan(self):
        active_ids = self._context.get('active_ids')
        total_active_ids = len(active_ids)

        i = 0
        tanggal_uji_prev, tuk_prev, metode_uji_prev, query_id = '', '', '', ''
        list_ids = []
        asesmen = self.env['sis.asesmen'].search([('id', 'in', active_ids)])
        for a in asesmen:
            tanggal_uji = a.tanggal_uji or ''
            tuk = a.tuk.id or ''
            metode_uji = a.tujuan_asesmen2.id or ''
            asesor = a.asesor_1.id or ''

            if tanggal_uji == '' or tuk == '' or metode_uji == '' or asesor == '':
                error = 'Admin LSPP harap mengisi informasi terkait tanggal uji, tuk, metode uji dan asesor'
                raise exceptions.Warning(error)

            if a.kegiatan:
                error = 'Asesmen yang terpilih sudah mempunyai kegiatan. Harap pilih asesmen yang lain'
                raise exceptions.Warning(error)

            if i > 0:
                query_id = query_id + 'OR id = ' + str(a.id)
                if tanggal_uji_prev != tanggal_uji:
                    error = 'Tanggal uji tidak sesuai. Harap samakan tanggal uji dari asesmen yang dipilih'
                    raise exceptions.Warning(error)
                if tuk_prev != tuk:
                    error = 'TUK tidak sesuai. Harap samakan TUK dari asesmen yang dipilih'
                    raise exceptions.Warning(error)
                if metode_uji_prev != metode_uji:
                    error = 'Metode uji / Tujuan asesmen tidak sesuai. Harap samakan metode uji dari asesmen yang dipilih'
                    raise exceptions.Warning(error)
            else:
                query_id = 'id = ' + str(a.id)

            tanggal_uji_prev = tanggal_uji
            tuk_prev = tuk
            metode_uji_prev = metode_uji
            tuk_name = a.tuk.name
            kota = a.tuk.kota.id
            metode_uji_name = a.tujuan_asesmen2.name
            list_ids.append(str(a.id))
            i = i + 1

        list = ','.join(list_ids)

        # create kegiatan
        data_temp = {
            'name': str(metode_uji_name) + ' ' + str(tuk_name) + ' ' + str(tanggal_uji_prev),
            'tipe_kegiatan': 'register',
            'tanggal_uji': tanggal_uji_prev,
            'tuk': tuk_prev,
            'kota': kota,
            'waktu_pendaftaran': str(tanggal_uji_prev) + ' 09:00:00'
        }
        new_kegiatan = self.env['sis.kegiatan'].create(data_temp)
        kegiatan_id = new_kegiatan.id

        # create sesi kegiatan
        i = 1
        sql = '''SELECT asesor_1, waktu_uji FROM sis_asesmen WHERE ''' + query_id + ''' GROUP BY asesor_1, waktu_uji'''
        self._cr.execute(sql)
        for data in self._cr.dictfetchall():
            asesor = data.get('asesor_1') or ''
            waktu_uji = data.get('waktu_uji') or ''
            data_temp1 = {
                'kegiatan': kegiatan_id or '',
                'name': 'Sesi ' + str(i) + ' (' + str(waktu_uji) + ' - 17:00)',
                'asesor_1': asesor,
                'waktu_uji_mulai': waktu_uji,
                'waktu_uji_akhir': 23.75,
                'waktu_registrasi_onsite': '09:00',
                'kuota': total_active_ids,
                'kode': str(i)
            }
            new_sesi = self.env['sis.kegiatan.sesi'].create(data_temp1)

            # create skema kegiatan
            sql2 = '''SELECT asesor_1, tujuan_asesmen2, waktu_uji, skema_sertifikasi FROM sis_asesmen WHERE 
                asesor_1 = %s AND waktu_uji = %s AND
                (
                ''' + query_id + '''
                ) 
                GROUP BY asesor_1, tujuan_asesmen2, waktu_uji, skema_sertifikasi'''
            self._cr.execute(sql2, (asesor, waktu_uji))
            for data2 in self._cr.dictfetchall():
                # get sesi
                sesi = self.env['sis.kegiatan.sesi'].search([
                    ('kegiatan', '=', kegiatan_id), ('asesor_1', '=', asesor), ('waktu_uji', '=', waktu_uji)
                ])
                for s in sesi:
                    sesi_id = s.id

                # get metode uji
                # metode_uji_id = ''
                # metode_uji_data = self.env['sis.md.metode_uji'].search([('code', '=', 'EASP')])
                # for mu in metode_uji_data:
                #     metode_uji_id = mu.id

                data_temp2 = {
                    'kegiatan': kegiatan_id or '',
                    'sesi': sesi_id or '',
                    'skema_sertifikasi': data2.get('skema_sertifikasi') or '',
                    #'metode_uji': data2.get('tujuan_asesmen2') or ''
                    'metode_uji': 14
                }
                new_skema = self.env['sis.kegiatan.skema_sertifikasi'].create(data_temp2)

        # create peserta kegiatan
        sesi_id = ''
        asesmen = self.env['sis.asesmen'].search([('id', 'in', active_ids)])
        for a in asesmen:
            # sesi = self.env['sis.kegiatan.sesi'].search([
            #     ('kegiatan', '=', kegiatan_id), ('asesor_1', '=', a.asesor_1.id), ('waktu_uji', '=', a.waktu_uji)
            # ])
            # for s in sesi:
            #     sesi_id = s.id

            # skema_sertifikasi = self.env['sis.kegiatan.skema_sertifikasi'].search([
            #     ('kegiatan', '=', kegiatan_id), ('metode_uji', '=', a.tujuan_asesmen2.id), ('skema_sertifikasi', '=', a.skema_sertifikasi.id)
            # ])
            skema_sertifikasi = self.env['sis.kegiatan.skema_sertifikasi'].search([
                ('kegiatan', '=', kegiatan_id), ('skema_sertifikasi', '=', a.skema_sertifikasi.id)
            ])
            for ss in skema_sertifikasi:
                sesi_id = s.id
                skema_sertifikasi_id = ss.id

            if a.tipe_pembayaran == 1:
                tipe_pembayaran = 'pribadi'
                approved_by = 'lspp'
            else:
                tipe_pembayaran = 'perusahaan'
                approved_by = 'institusi'

            data_temp3 = {
                'kegiatan': kegiatan_id or '',
                'sesi': sesi_id or '',
                'skema_sertifikasi': skema_sertifikasi_id or '',
                'peserta': a.peserta.id or '',
                'sector': a.sector or '',
                'state': 'approved',
                'tipe_pembayaran': tipe_pembayaran,
                'approved_by': approved_by,
                'registered_by': a.institusi.id or ''
            }
            peserta = self.env['sis.kegiatan.peserta'].create(data_temp3)
            peserta_id = peserta.id

            # update asesmen
            a.write({'kegiatan': kegiatan_id})
            a.write({'kegiatan_sesi': sesi_id})
            a.write({'kegiatan_skema': skema_sertifikasi_id})
            a.write({'kegiatan_peserta': peserta_id})

            # update invoice
            if a.invoice:
                invoice = self.env['sis.invoice'].search([('id', '=', a.invoice.id)])
                for inv in invoice:
                    inv.write({'kegiatan': kegiatan_id})
                    inv.write({'sesi': sesi_id})

