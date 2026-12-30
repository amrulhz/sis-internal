# -*- coding: utf-8 -*-

from odoo import models, fields, api, _
from datetime import datetime, timedelta, date, time
from odoo.tools import DEFAULT_SERVER_DATETIME_FORMAT

class Kegiatan(models.Model):
    _name = 'sis.kegiatan'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Kegiatan'

    name = fields.Char(string="Judul Kegiatan", track_visibility='onchange', required=True)
    tanggal_uji = fields.Datetime(string="Tanggal", track_visibility='onchange', required=True)
    waktu_pendaftaran = fields.Datetime(string="Tanggal Pendaftaran", required=True, help="Tanggal Pendaftaran mulai dibuka untuk Kegiatan ini")
    tipe_kegiatan = fields.Selection([('register', 'Uji Kompetensi'), ('refreshment', 'Sertifikasi Ulang')], string="Tipe Kegiatan", track_visibility='onchange', required=True)
    jenis_kegiatan = fields.Selection([('public', 'Publik'), ('private', 'Privat')], string="Jenis Kegiatan", default='public', track_visibility='onchange')
    cat_refreshment = fields.Selection([('full_in_house', 'Fully Inhouse'), ('semi_inhouse', 'Semi Inhouse'), ('public', 'Publik'), ('swakelola', 'Swakelola'), ('perpanjangan', 'Perpanjangan')], string="Kategori Sertifikasi Ulang", track_visibility='onchange', required=False)
    organizer = fields.Many2one('sis.kontak.institusi', store=True, string="Penyelenggara", track_visibility='onchange', domain="[('active','=',True)]")
    koordinator_kegiatan = fields.Char(string="Koordinator", track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    kota = fields.Many2one('sis.md.kota', string='Kota', ondelete='restrict', track_visibility='onchange', required=True)
    tuk = fields.Many2one('sis.md.tuk', string="Tempat", ondelete='restrict', track_visibility='onchange', required=True)
    host = fields.Many2one('sis.md.tuk', string="Host", ondelete='restrict', track_visibility='onchange')
    ruang_kegiatans = fields.One2many('sis.kegiatan.ruang', 'kegiatan', string="Ruang", track_visibility='onchange')
    sesi_kegiatans = fields.One2many('sis.kegiatan.sesi', 'kegiatan', string="Sesi", track_visibility='onchange')
    skema_sertifikasi_kegiatans = fields.One2many('sis.kegiatan.skema_sertifikasi', 'kegiatan', string="Skema Sertifikasi", track_visibility='onchange')
    pengawas_kegiatans = fields.One2many('sis.kegiatan.pengawas', 'kegiatan', string="Pengawas/Support", track_visibility='onchange')
    peserta_kegiatans = fields.One2many('sis.kegiatan.peserta', 'kegiatan', string="Peserta", track_visibility='onchange')
    jumlah_peserta = fields.Integer(string="Jumlah Peserta", compute="_jumlah_peserta", track_visibility='onchange')
    state = fields.Selection([
        ('draft', 'Draft'),
        ('approved', 'Disetujui'),
        ('cancelled', 'Dibatalkan')
    ], string="Status", readonly=False, copy=False, default='draft', track_visibility='onchange')

    #tambahan field untuk eksport ke BNSP
    kode_sumber_anggaran = fields.Char(string="Kode Sumber Anggaran", default='4', size=1, required=True)
    kode_kementrian = fields.Char(string="Kode Kementrian", default='100', size=3, required=True)

    #@api.constrains('peserta_kegiatans')
    @api.depends('peserta_kegiatans')
    def _jumlah_peserta(self):
        for r in self:
            if r is None:
                jumlah_peserta = 0
            else:
                jumlah_peserta = len(r.peserta_kegiatans)
            r.jumlah_peserta = jumlah_peserta

    @api.onchange('kota')
    def _onchange_kota(self):
        if self.kota:
            return {'domain': {'tuk': [('kota', '=', self.kota.id)]}}
        else:
            return {'domain': {'tuk': []}}

    @api.multi
    def action_approved(self):
        self.write({'state': 'approved'})

    @api.multi
    def action_cancelled(self):
        self.write({'state': 'cancelled'})

    @api.multi
    def action_alokasi_peserta(self):
        # sesis = self.env['sis.kegiatan.sesi'].search([('kegiatan', '=', self.id)])
        # for sesi in sesis:
        #     last_peserta_id = 0
        #     ruangs = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id),('sesi', '=', sesi.id)])
        #     for ruang in ruangs:
        #         ctr = 1
        #         no = 1
        #         id_pengawas = ''
        #         pengawass = self.env['sis.kegiatan.pengawas'].search([('kegiatan', '=', self.id), ('ruang', '=', ruang.id)])
        #         for pengawas in pengawass:
        #             id_pengawas = pengawas.id
        #
        #         pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.id),('id', '>', last_peserta_id),('sesi', '=', sesi.id)], order='skema_prioritas asc, nama_peserta asc')
        #         for peserta in pesertas:
        #             if ctr <= ruang.kuota:
        #                 #if peserta.ruang is not None:
        #                 no_kursi = str(no).zfill(3)
        #                 peserta.write({'ruang': ruang.id})
        #                 peserta.write({'pengawas': id_pengawas})
        #                 peserta.write({'nomor_kursi': no_kursi})
        #                 last_peserta_id = peserta.id
        #                 ctr = ctr + 1
        #                 no = no + 1

        # reset ruang, pengawas dan no kursi peserta
        pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.id)])
        for peserta in pesertas:
            peserta.write({'ruang': ''})
            peserta.write({'pengawas': ''})
            peserta.write({'nomor_kursi': ''})

        # assign ruang, pengawas dan no kursi
        sesis = self.env['sis.kegiatan.sesi'].search([('kegiatan', '=', self.id)])
        for sesi in sesis:
            ruang_tuk = {}
            ruang_kegiatans = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id),('sesi', '=', sesi.id)])
            for ruang_kegiatan in ruang_kegiatans:
                ruang_tuk[ruang_kegiatan.id] = ruang_kegiatan.kuota

            no_kursi_tuk = {}
            ruang_kegiatans = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id), ('sesi', '=', sesi.id)])
            for ruang_kegiatan in ruang_kegiatans:
                no_kursi_tuk[ruang_kegiatan.ruang.id] = 1

            pengawas_tuk = {}
            # ruang_kegiatans = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id), ('sesi', '=', sesi.id)])
            # for ruang_kegiatan in ruang_kegiatans:
            #     pengawas_tuk[ruang_kegiatan.id] = 1
            pengawas_kegiatans = self.env['sis.kegiatan.pengawas'].search([('kegiatan', '=', self.id)])
            for pengawas_kegiatan in pengawas_kegiatans:
                pengawas_tuk[pengawas_kegiatan.id] = 1

            peserta_tuk = {}
            ruang_kegiatans = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id), ('sesi', '=', sesi.id)])
            for ruang_kegiatan in ruang_kegiatans:
                peserta_tuk[ruang_kegiatan.id] = 1

            pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', self.id),('sesi', '=', sesi.id)],order='skema_prioritas asc, nama_peserta asc')
            for peserta in pesertas:
                ruangs = self.env['sis.kegiatan.ruang'].search([('kegiatan', '=', self.id),('sesi', '=', sesi.id),('skema_sertifikasi','=',peserta.skema_sertifikasi.id)],order='name asc')
                for ruang in ruangs:
                    if peserta_tuk[ruang.id] <= ruang.kuota:
                        # assign pengawas
                        id_pengawas = ''
                        pengawass = self.env['sis.kegiatan.pengawas'].search([('kegiatan', '=', self.id), ('ruang', '=', ruang.id)])
                        for pengawas in pengawass:
                            if pengawas_tuk[pengawas.id] <= pengawas.jumlah_peserta:
                                id_pengawas = pengawas.id
                                pengawas_tuk[pengawas.id] = int(pengawas_tuk[pengawas.id]) + 1
                                break

                        no_kursi_temp = no_kursi_tuk[ruang.ruang.id]
                        peserta_tuk_temp = peserta_tuk[ruang.id]
                        no_kursi = str(no_kursi_temp).zfill(3)
                        peserta.write({'ruang': ruang.id})
                        peserta.write({'nama_ruang': ruang.ruang.name})
                        peserta.write({'pengawas': id_pengawas})
                        peserta.write({'nomor_kursi': no_kursi})
                        peserta_tuk[ruang.id] = int(peserta_tuk_temp) + 1
                        no_kursi_tuk[ruang.ruang.id] = int(no_kursi_temp) + 1
                        break

    peserta_count = fields.Integer(compute='_peserta_count', string='# Peserta Uji')
    peserta_hadir_count = fields.Integer(compute='_peserta_hadir_count', string='# Peserta Hadir')
    
    @api.multi
    def _peserta_count(self):
        for each in self:
            peserta_ids = self.env['sis.kegiatan.peserta'].sudo().search([('kegiatan', '=', each.id)])
            each.peserta_count = len(peserta_ids)
    @api.multi
    def _peserta_hadir_count(self):
        for each in self:
            peserta_hadir_ids = self.env['sis.kegiatan.peserta'].sudo().search([('kegiatan', '=', each.id),('state','=','attend')])
            each.peserta_hadir_count = len(peserta_hadir_ids)

    @api.multi
    def peserta_view(self):
        self.ensure_one()
        domain = [
            ('kegiatan', '=', self.id)]
        return {
            'name': _('Peserta Uji'),
            'domain': domain,
            'res_model': 'sis.kegiatan.peserta',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah peserta uji...
                        </p>'''),
            'limit': 80,
            'context': "{'default_kegiatan': '%s'}" % self.id
        }

    @api.multi
    def peserta_hadir_view(self):
        self.ensure_one()
        domain = [
            ('kegiatan', '=', self.id),
            ('state', '=', 'attend')]
        return {
            'name': _('Peserta Uji'),
            'domain': domain,
            'res_model': 'sis.kegiatan.peserta',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah peserta uji...
                        </p>'''),
            'limit': 80,
            'context': "{'default_kegiatan': '%s'}" % self.id
        }        

    @api.multi
    def print_absensi_ruang(self):
        return self.env['report'].get_action(self, 'sis_kegiatan.laporan_absensi_ruang')

    @api.multi
    def print_absensi_pengawas(self):
        return self.env['report'].get_action(self, 'sis_kegiatan.laporan_absensi_pengawas')

    @api.multi
    def print_lampiran_peserta_uji(self):
        return self.env['report'].get_action(self, 'sis_kegiatan.laporan_lampiran_peserta_uji')

class SesiKegiatan(models.Model):
    _name = 'sis.kegiatan.sesi'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Sesi Kegiatan'
    
    #field name readonly=False, store=True, untuk import data
    name = fields.Char(string="Nama Sesi", compute="_get_name", track_visibility='onchange')
    kode = fields.Char(string="Kode Sesi", track_visibility='onchange', required=True)
    waktu_registrasi_onsite = fields.Char(string="Waktu Pendaftaran", required=True, size=11, help="Waktu pendaftaran di tempat kegiatan dimulai sampai dengan (contoh: 08:00-09:00)")
    waktu_uji_mulai = fields.Float(string="Waktu Mulai", track_visibility='onchange', required=True)
    waktu_uji_akhir = fields.Float(string="Waktu Akhir", track_visibility='onchange', required=True)
    kuota = fields.Integer(string="Kuota", track_visibility='onchange', required=True)
    asesor_1 = fields.Many2one('sis.kontak.partner', string="Asesor 1", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','asesor')]")
    asesor_2 = fields.Many2one('sis.kontak.partner', string="Asesor 2", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','asesor')]")
    kegiatan = fields.Many2one('sis.kegiatan', ondelete='restrict', string="Kegiatan", track_visibility='onchange', required=True)
    skema_sertifikasi_kegiatans = fields.One2many('sis.kegiatan.skema_sertifikasi', 'sesi', string="Skema Sertifikasi", track_visibility='onchange')
    waktu_uji = fields.Char(string="Waktu", compute="_waktu_uji")

    @api.constrains('waktu_uji_mulai', 'waktu_uji_akhir')
    def _waktu_uji(self):
        for r in self:
            r.waktu_uji = str(r.waktu_uji_mulai) + ' - ' + str(r.waktu_uji_akhir)

    @api.depends('kode', 'waktu_uji_mulai', 'waktu_uji_akhir')
    def _get_name(self):
        for r in self:
            if r.kode and r.waktu_uji_mulai and r.waktu_uji_akhir:
                #mulai = timedelta(hours=r.waktu_uji_mulai)
                #akhir = timedelta(hours=r.waktu_uji_akhir)
                #mulai_time = "{:%H:%M}".format(mulai)
                #akhir_time = "{:%H:%M}".format(akhir)
                mulai = '{0:02.0f}:{1:02.0f}'.format(*divmod(float(r.waktu_uji_mulai) * 60, 60))
                akhir = '{0:02.0f}:{1:02.0f}'.format(*divmod(float(r.waktu_uji_akhir) * 60, 60))
                r.name = 'Sesi ' + str(r.kode) + ' (' + str(mulai) + ' - ' + str(akhir) + ')'

    # def _check_kode_numeric(self):
    #     for obj in self:
    #         if not obj.kode.isdigit():
    #             return False
    #     return True

    #_constraints = [(_check_kode_numeric, ('Kode Sesi harus dalam format angka!'), ['kode'])]

class SkemaSertifikasiKegiatan(models.Model):
    _name = 'sis.kegiatan.skema_sertifikasi'
    _inherit = 'mail.thread'
    _rec_name = 'kode_kegiatan'
    _description = 'Skema Kegiatan'

    #name = fields.Char(string="Nama Skema Sertifikasi", compute='_get_skema_name', track_visibility='onchange')
    kode_kegiatan = fields.Char(string='Kode Kegiatan', readonly=True, store=True, compute='_get_kode_kegiatan', track_visibility='onchange')
    kegiatan = fields.Many2one('sis.kegiatan', ondelete='restrict', string="Kegiatan", track_visibility='onchange', required=True)
    sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", track_visibility='onchange', required=True)
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", track_visibility='onchange', required=True)
    skema_sertifikasi_ruangs = fields.One2many('sis.kegiatan.ruang', 'skema_sertifikasi', string="Ruang", track_visibility='onchange')
    bidang_uji_level = fields.Char(string='Bidang / Level Uji', compute='_get_bidang_uji_level', track_visibility='onchange')
    metode_uji = fields.Many2one('sis.md.metode_uji', string='Metode Uji', track_visibility='onchange', required=True)
    skema_sertifikasi_pesertas = fields.One2many('sis.kegiatan.peserta', 'skema_sertifikasi', string="Peserta", track_visibility='onchange')
    bidang_uji = fields.Many2one('sis.md.bidang_uji', store=True, string="Bidang Uji", compute='_get_bidang_uji', track_visibility='onchange')

    @api.depends('skema_sertifikasi', 'sesi', 'metode_uji')
    def _get_kode_kegiatan(self):
        for r in self:
            if r.skema_sertifikasi and r.sesi.name and r.metode_uji.name:
                r.kode_kegiatan = str(r.skema_sertifikasi.name) + '-' + str(r.metode_uji.name) + '-' + str(r.sesi.name)

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji_level(self):
        for r in self:
            bidang_uji = str(r.skema_sertifikasi.bidang_uji.name)
            level = str(r.skema_sertifikasi.level)
            r.bidang_uji_level = bidang_uji + ' - ' + level

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji(self):
        for r in self:
            r.bidang_uji = r.skema_sertifikasi.bidang_uji.id

    def _check_duplicate_skema(self):
        for r in self:
            peserta = self.env['sis.kegiatan.skema_sertifikasi'].search([('skema_sertifikasi', '=', r.skema_sertifikasi.id), ('sesi', '=', r.sesi.id), ('metode_uji', '=', r.metode_uji.id), ('id', '!=', r.id)])
            if peserta:
                return False
            else:
                return True

    def _check_valid_metode_uji(self):
        for r in self:
            metode = self.env['sis.md.biaya_uji'].search([('id_schema', '=', r.skema_sertifikasi.id), ('metode_uji', '=', r.metode_uji.id)])
            if metode:
                return True
            else:
                return False

    _constraints = [
        (_check_duplicate_skema, ('Duplikat Skema Kegiatan!'), ['skema_sertifikasi']),
        (_check_valid_metode_uji, ('Metode uji tidak terdaftar di skema sertifikasi!'), ['skema_sertifikasi'])
    ]

class RuangKegiatan(models.Model):
    _name = 'sis.kegiatan.ruang'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Ruang Kegiatan'

    name = fields.Char(string="Nama Ruang", compute="_get_nama_ruang", track_visibility='onchange')
    ruang = fields.Many2one('sis.md.ruang_tuk', string="Ruang", track_visibility='onchange', required=True)
    kode = fields.Char(string="Kode Ruang", readonly=True, store=True, compute='_get_kode_ruang', track_visibility='onchange')
    kuota = fields.Integer(string="Kuota Ruang", track_visibility='onchange', required=True)
    kegiatan = fields.Many2one('sis.kegiatan', ondelete='restrict', string="Kegiatan", track_visibility='onchange', required=True)
    skema_sertifikasi = fields.Many2one('sis.kegiatan.skema_sertifikasi', string="Skema Kegiatan", track_visibility='onchange', required=True)
    ruang_pengawas_kegiatans = fields.One2many('sis.kegiatan.pengawas', 'ruang', string="Pengawas/Support", track_visibility='onchange')
    ruang_peserta_kegiatans = fields.One2many('sis.kegiatan.peserta', 'ruang', string="Peserta", track_visibility='onchange')
    nama_sesi = fields.Char(string="Sesi", compute="_get_nama_sesi", track_visibility='onchange')
    sesi = fields.Many2one('sis.kegiatan.sesi', readonly=True, store=True, compute='_get_sesi', string="Sesi", track_visibility='onchange')
    skema_prioritas = fields.Integer(string="Skema Prioritas", readonly=True, store=True, compute="_get_skema_prioritas", track_visibility='onchange')

    @api.depends('skema_sertifikasi', 'ruang')
    def _get_nama_ruang(self):
        for r in self:
            skema_sertifikasi = r.skema_sertifikasi.kode_kegiatan
            nama_ruang = r.ruang.name
            r.name = str(nama_ruang) + ' (' + str(skema_sertifikasi) + ')'

    @api.depends('skema_sertifikasi')
    def _get_nama_sesi(self):
        for r in self:
            nama_sesi = r.skema_sertifikasi.sesi.name
            r.nama_sesi = nama_sesi

    @api.depends('skema_sertifikasi')
    def _get_sesi(self):
        for r in self:
            sesi = r.skema_sertifikasi.sesi.id
            r.sesi = sesi

    @api.depends('skema_sertifikasi')
    def _get_kode_ruang(self):
        for r in self:
            if r.skema_sertifikasi.sesi.kode is not False:
                year = str(datetime.now().year)
                month = str(datetime.now().month)
                day = str(datetime.now().day)
                if r.skema_sertifikasi.sesi.kode and r.skema_sertifikasi.sesi.kegiatan.tuk.kode:
                    kode_sesi = str(r.skema_sertifikasi.sesi.kode)
                    kode_tuk = str(r.skema_sertifikasi.sesi.kegiatan.tuk.kode)
                    r.kode = year + month + day + kode_sesi + kode_tuk

    @api.depends('skema_sertifikasi')
    def _get_skema_prioritas(self):
        for r in self:
            priority = str(r.skema_sertifikasi.skema_sertifikasi.priority)
            r.skema_prioritas = priority

    @api.onchange('skema_sertifikasi')
    def _onchange_skema_sertifikasi(self):
        if self.skema_sertifikasi:
            return {'domain': {'name': [('tuk_id', '=', self.skema_sertifikasi.sesi.kegiatan.tuk.id)]}}
        else:
            return {'domain': {'tuk': []}}

    @api.onchange('name')
    def _onchange_name(self):
        if self.name:
            kuota_ruang = self.env['sis.md.ruang_tuk'].search([('id', '=', self.name.id)])
            if kuota_ruang is not None:
                self.kuota = kuota_ruang[0].kapasitas
            else:
                self.kuota = 0
        else:
            self.kuota = 0

    def _check_kuota_ruang(self):
        for r in self:
            kuota_ruang = r.kuota
            kuota_sesi = r.sesi.kuota
            if kuota_sesi < kuota_ruang:
                return False
        return True

    _constraints = [
        (_check_kuota_ruang, ('Kuota ruang melebihi kuota sesi!'), ['kuota'])
    ]

class PengawasKegiatan(models.Model):
    _name = 'sis.kegiatan.pengawas'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Pengawas'

    name = fields.Char(string="Nama Pengawas/Support", track_visibility='onchange', required=True)
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", track_visibility='onchange', required=True)
    ruang = fields.Many2one('sis.kegiatan.ruang', ondelete='restrict', string="Ruang Uji", track_visibility='onchange', required=True)
    pengawas_peserta_kegiatans = fields.One2many('sis.kegiatan.peserta', 'pengawas', string="Peserta", track_visibility='onchange')
    skema_sertifikasi = fields.Char(string="Skema Sertifikasi", compute="_get_skema_sertifikasi", track_visibility='onchange')
    jumlah_peserta = fields.Integer(string="Jumlah peserta uji yang diawasi", track_visibility='onchange', required=True)

    # @api.constrains('pengawas_peserta_kegiatans')
    # def _jumlah_peserta(self):
    #     for r in self:
    #         jumlah_peserta = len(r.pengawas_peserta_kegiatans)
    #         r.jumlah_peserta = jumlah_peserta

    @api.depends('ruang')
    def _get_skema_sertifikasi(self):
        for r in self:
            skema_sertifikasi = r.ruang.skema_sertifikasi.kode_kegiatan
            r.skema_sertifikasi = skema_sertifikasi

    def _check_duplicate_pengawas(self):
        for r in self:
            pengawas = self.env['sis.kegiatan.pengawas'].search([('kegiatan', '=', r.kegiatan.id), ('ruang', '=', r.ruang.id), ('name', '=', r.name), ('id', '!=', r.id)])
            if pengawas:
                return False
            else:
                return True

    _constraints = [
        (_check_duplicate_pengawas, ('Pengawas sudah ada untuk sesi, ruang dan bidang uji ini!'), ['name'])
    ]

class PesertaKegiatan(models.Model):
    _name = 'sis.kegiatan.peserta'
    _inherit = 'mail.thread'
    _rec_name = 'nama_peserta'
    _description = 'Peserta'

    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", ondelete='restrict', track_visibility='onchange', required=True, domain="[('category','=','asesi')]")
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", track_visibility='onchange', required=True)
    ruang = fields.Many2one('sis.kegiatan.ruang', string="Ruang", track_visibility='onchange')
    nama_ruang = fields.Char(string="Ruang", readonly=True, store=True, track_visibility='onchange')
    pengawas = fields.Many2one('sis.kegiatan.pengawas', string="Pengawas/Support", track_visibility='onchange')
    nama_sesi = fields.Char(string="Sesi", readonly=True, store=True, compute="_get_nama_sesi", track_visibility='onchange')
    nama_peserta = fields.Char(string="Peserta", readonly=True, store=True, compute="_get_nama_peserta", track_visibility='onchange')
    nomor_kursi = fields.Char(string="No Kursi", readonly=True, store=True, track_visibility='onchange')
    nia = fields.Char(string="Nomor Induk Asesi", readonly=True, store=True, compute="_get_nia", track_visibility='onchange')
    nik = fields.Char(string="Nomor Induk Kependudukan (KTP)", readonly=True, store=True, compute="_get_nik", track_visibility='onchange')
    institusi = fields.Char(string="Institusi", readonly=True, store=True, compute="_get_institusi")
    alias_institusi = fields.Char(string="Unit Kerja", readonly=True, store=True, compute="_get_alias_institusi")
    institusi2 = fields.Many2one('sis.kontak.institusi', readonly=True, store=True, string="Institusi", compute="_get_institusi_id", domain="[('active','=',True)]")
    bidang_uji_level = fields.Char(string="Bidang - Level", readonly=True, store=True, compute="_get_bidang_uji_level", track_visibility='onchange')
    level = fields.Char(string="Level", readonly=True, store=True, compute="_get_level")
    metode_uji = fields.Char(string="Metode", readonly=True, store=True, compute="_get_metode_uji", track_visibility='onchange')
    metode_uji_code = fields.Char(string="Metode", readonly=True, store=True, compute="_get_metode_uji", track_visibility='onchange')
    registered_by = fields.Many2one('sis.kontak.institusi', store=True, string="Didaftarkan oleh", track_visibility='onchange', domain="[('active','=',True)]")
    approved_by = fields.Selection([
        ('lspp', 'LSPP'),
        ('institusi', 'PIC (Institusi)')], string="Disetujui oleh", track_visibility='onchange')
    pic = fields.Many2one('sis.kontak.pic_institusi', string="PIC", ondelete='restrict', track_visibility='onchange')    
    tipe_pembayaran = fields.Selection([
        ('pribadi', 'Pribadi'),
        ('perusahaan', 'Perusahaan')], string="Tipe Pembayaran", track_visibility='onchange')
    state = fields.Selection([
        ('registered', 'Terdaftar'),
        ('rejected', 'Ditolak'),
        ('approved', 'Disetujui'),
        ('attend', 'Hadir'),
        ('absence', 'Tidak Hadir'),
        ('cancelled', 'Dibatalkan')
    ], string="Status", readonly=False, copy=False, default='registered', track_visibility='onchange')
    skema_sertifikasi_id = fields.Integer(string="Skema Sertifikasi ID", compute="_get_skema_sertifikasi_id", store=True)
    skema_sertifikasi = fields.Many2one('sis.kegiatan.skema_sertifikasi', string="Skema Sertifikasi Kegiatan", track_visibility='onchange', required=True)
    sesi = fields.Many2one('sis.kegiatan.sesi', string="Sesi", track_visibility='onchange', required=True)
    skema_prioritas = fields.Integer(string="Skema Prioritas", readonly=True, store=True, compute="_get_skema_prioritas")
    bidang_uji = fields.Many2one('sis.md.bidang_uji', store=True, string="Bidang Uji", compute="_get_bidang_uji")
    skema = fields.Many2one('sis.md.skema_sertifikasi', store=True, string="Skema Sertifikasi", compute="_get_skema_sertifikasi_id")
    tanggal_uji = fields.Date(string="Tanggal Uji", store=True, compute="_get_tanggal_uji", track_visibility='onchange')
    is_fast_track = fields.Boolean(string='Fast Track?', default=False, track_visibility='onchange')
    asesor_1 = fields.Many2one('sis.kontak.partner', string="Asesor 1", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','asesor')]")
    asesor_2 = fields.Many2one('sis.kontak.partner', string="Asesor 2", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','asesor')]")
    expert = fields.Many2one('sis.kontak.partner', string="Tenaga Ahli", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','expert')]")
    peninjau = fields.Many2one('sis.kontak.partner', string="Peninjau", ondelete='restrict', track_visibility='onchange', required=False, domain="[('category','=','asesor')]")
    asesor_1_sent = fields.Boolean(string='Email Penegasan Asesor 1 terkirim', track_visibility='onchange')
    asesor_2_sent = fields.Boolean(string='Email Penegasan Asesor 2 terkirim', track_visibility='onchange')
    expert_sent = fields.Boolean(string='Email Penegasan Tenaga Ahli terkirim', track_visibility='onchange')
    meet_url = fields.Text(string="Url Meeting", track_visibility='onchange')
    meet_description = fields.Text(string="Meeting Description", track_visibility='onchange')
    sector = fields.Selection([(1, 'Syariah'), (2, 'Konvensional')], string="Sektor", track_visibility='onchange')

    # @api.depends('pengawas')
    # def _get_default_ruang(self):
    #     for r in self:
    #         ruang = r.pengawas.ruang.id
    #         r.ruang = ruang

    @api.onchange('registered_by')
    def _onchange_registered_by(self):
        if self.registered_by:
            return {'domain': {'pic': [('institusi', '=', self.registered_by.id)]}}
        else:
            return {'domain': {'pic': []}}

    @api.depends('sesi')
    def _get_nama_sesi(self):
        for r in self:
            nama_sesi = r.sesi.name
            r.nama_sesi = nama_sesi

    @api.depends('peserta')
    def _get_nama_peserta(self):
        for r in self:
            nama_peserta = r.peserta.name
            r.nama_peserta = nama_peserta

    @api.depends('peserta')
    def _get_nia(self):
        for r in self:
            nia = r.peserta.nia
            r.nia = nia

    @api.depends('peserta')
    def _get_nik(self):
        for r in self:
            nik = r.peserta.nik
            r.nik = nik

    @api.depends('peserta')
    def _get_institusi(self):
        for r in self:
            institusi = r.peserta.institusi.name
            r.institusi = institusi

    @api.depends('peserta')
    def _get_alias_institusi(self):
        for r in self:
            alias_institusi = r.peserta.institusi.alias
            r.alias_institusi = alias_institusi

    @api.depends('peserta')
    def _get_institusi_id(self):
        for r in self:
            institusi = r.peserta.institusi.id
            r.institusi2 = institusi

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji_level(self):
        for r in self:
            if r.skema_sertifikasi:
                skema_name = str(r.skema_sertifikasi.skema_sertifikasi.name)
                r.bidang_uji_level = skema_name

    @api.depends('skema_sertifikasi')
    def _get_level(self):
        for r in self:
            if r.skema_sertifikasi:
                level_name = str(r.skema_sertifikasi.skema_sertifikasi.level)
                r.level = level_name

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji(self):
        for r in self:
            r.bidang_uji = r.skema_sertifikasi.skema_sertifikasi.bidang_uji.id

    @api.depends('skema_sertifikasi')
    def _get_metode_uji(self):
        for r in self:
            metode_uji = r.skema_sertifikasi.metode_uji.name
            r.metode_uji = metode_uji
            metode_uji_code = r.skema_sertifikasi.metode_uji.code
            r.metode_uji_code = metode_uji_code

    @api.depends('skema_sertifikasi')
    def _get_skema_sertifikasi_id(self):
        for r in self:
            skema_sertifikasi_id = r.skema_sertifikasi.skema_sertifikasi.id
            r.skema_sertifikasi_id = skema_sertifikasi_id
            r.skema = r.skema_sertifikasi.skema_sertifikasi

    @api.depends('skema_sertifikasi')
    def _get_skema_prioritas(self):
        for r in self:
            priority = str(r.skema_sertifikasi.skema_sertifikasi.priority)
            r.skema_prioritas = priority

    @api.depends('kegiatan')
    def _get_tanggal_uji(self):
        for r in self:
            tanggal = datetime.strptime(r.kegiatan.tanggal_uji, DEFAULT_SERVER_DATETIME_FORMAT).strftime("%Y-%m-%d")
            r.tanggal_uji = tanggal

    @api.onchange('sesi')
    def _onchange_sesi(self):
        if self.sesi:
            return {'domain': {'skema_sertifikasi': [('sesi', '=', self.sesi.id)]}}
        else:
            return {'domain': {'skema_sertifikasi': []}}

    @api.onchange('skema_sertifikasi','peserta')
    def _onchange_peserta(self):
        if self.peserta:
            valid = True
            message = ''
            current = datetime.now()
            #sertifikats = self.env['sis.test.sertifikat'].sudo().search([('peserta_uji', '=', self.peserta.id), ('active', '=', True), ('skema_sertifikasi', '=', self.skema_sertifikasi.id)])
            sertifikats = self.env['sis.test.sertifikat'].sudo().search([('peserta_uji', '=', self.peserta.id), ('active', '=', True), ('bidang_uji', '=', self.bidang_uji.id)])
            for sertifikat in sertifikats:
                if self.kegiatan.tipe_kegiatan == 'refreshment':
                    # if datetime.strptime(sertifikat.kadaluarsa, "%Y-%m-%d") <= current:
                    #     message = 'Peserta ' + self.peserta.name + ' tidak dapat mengikuti refreshment karena sertifikatnya (' + self.skema_sertifikasi.skema_sertifikasi.name + ') saat ini sudah kadaluarsa'
                        valid = True
                        break
                else:
                    if int(sertifikat.skema_sertifikasi.priority) > int(self.skema_sertifikasi.skema_sertifikasi.priority):
                        message = 'Peserta ' + self.peserta.name + ' tidak dapat mengikuti kegiatan ini, karena sudah memiliki sertifikat 1 level di atasnya yang masih berlaku dengan nomor ' + sertifikat.code + '.'
                        valid = False
                        break

                    if int(sertifikat.skema_sertifikasi.priority) == int(self.skema_sertifikasi.skema_sertifikasi.priority) and datetime.strptime(sertifikat.kadaluarsa, "%Y-%m-%d") > current:
                        message = 'Peserta ' + self.peserta.name + ' tidak dapat mengikuti kegiatan ini karena sudah memiliki sertifikat di skema yang sama (' + sertifikat.code + ', ' + self.skema_sertifikasi.skema_sertifikasi.name + ')'
                        valid = False
                        break                             

                    # Kondisi di bawah, untuk sementara di-hold, dikarenakan ada kemungkinan asesi bisa ambil sertifikat level sebelumnya di institusi lain
                    # if int(sertifikat.skema_sertifikasi.priority)+1 != int(self.skema_sertifikasi.skema_sertifikasi.priority):
                    #     message = 'Peserta ' + self.peserta.name + ' tidak dapat mengikuti kegiatan ini, karena belum terdaftar di level sebelumnya.'
                    #     valid = False
                    #     break

            if valid == False:
                return {
                    'warning': {'title': _('Error'), 'message': _(message), },
                }

    @api.onchange('metode_uji')
    def _onchange_metode_uji_directur(self):
        if self.metode_uji == 'E-Test':
            pekerjaan = self.env['sis.kontak.pekerjaan'].sudo().search(
                [('jabatan', '=ilike', 'Direktur Bidang Sertifikasi & Surveilan')])
            for each in pekerjaan:
                if (each.institusi.alias).lower() == 'lspp':
                    self.asesor_1 = each.partner.id

    def _check_kuota(self):
        for r in self:
            if r.kegiatan and r.peserta:
                #jumlah_peserta = r.kegiatan.jumlah_peserta
                #kuota_tuk = r.kegiatan.tuk.total_kuota
                peserta = self.env['sis.kegiatan.peserta'].search([('sesi', '=', r.sesi.id), ('kegiatan', '=', r.kegiatan.id)])
                jumlah_peserta = len(peserta)
                kuota_sesi = r.sesi.kuota
                if jumlah_peserta > kuota_sesi:
                    return False
        return True

    def _check_duplicate_peserta(self):
        for r in self:
            peserta = self.env['sis.kegiatan.peserta'].search([('peserta', '=', r.peserta.id), ('sesi', '=', r.sesi.id), ('id', '!=', r.id)])
            if peserta:
                return False
            else:
                return True

    def _check_sertifikat_peserta(self):
        current = datetime.now()
        # sertifikats = self.env['sis.test.sertifikat'].sudo().search(
        #     [('peserta_uji', '=', self.peserta.id), ('active', '=', True),
        #      ('skema_sertifikasi', '=', self.skema_sertifikasi.id)])
        for r in self:
            sertifikats = self.env['sis.test.sertifikat'].sudo().search(
            [('peserta_uji', '=', r.peserta.id), ('active', '=', True),
             ('bidang_uji', '=', r.bidang_uji.id)])
            for sertifikat in sertifikats:
                if self.kegiatan.tipe_kegiatan == 'refreshment':
                    # if datetime.strptime(sertifikat.kadaluarsa, "%Y-%m-%d") <= current:
                        return True
                else:
                    if int(sertifikat.skema_sertifikasi.priority) > int(self.skema_sertifikasi.skema_sertifikasi.priority):
                        return False
                    
                    if int(sertifikat.skema_sertifikasi.priority) == int(self.skema_sertifikasi.skema_sertifikasi.priority) and datetime.strptime(sertifikat.kadaluarsa, "%Y-%m-%d") > current:
                        return False

                    # Kondisi di bawah, untuk sementara di-hold, dikarenakan ada kemungkinan asesi bisa ambil sertifikat level sebelumnya di institusi lain
                    # if int(sertifikat.skema_sertifikasi.priority)+1 != int(self.skema_sertifikasi.skema_sertifikasi.priority):
                    #     return False
        return True

    def _check_fast_track(self):
        for r in self:
            if r.is_fast_track:
                peserta = self.env['sis.test.hasil_uji'].search([
                    ('peserta_uji', '=', r.peserta.id), ('is_fast_track', '=', True),
                    ('skema_sertifikasi.bidang_uji.code', '=', 'MR')
                ])
                print(peserta)
                if peserta:
                    return False
                else:
                    return True
            return True

    # def _check_tanggal_kegiatan(self):
    #     for r in self:
    #         if r.kegiatan.tipe_kegiatan != 'refreshment':
    #             tanggal_kegiatan = r.kegiatan.tanggal_uji
    #             hari_ini = str(date.today() + timedelta(days=1))
    #             if tanggal_kegiatan < hari_ini:
    #                 return False
    #     return True

    _constraints = [
        (_check_kuota, ('Kuota TUK tidak mencukupi!'), ['peserta']),
        (_check_duplicate_peserta, ('Peserta sudah pernah mendaftar di sesi ini!'), ['peserta']),
        (_check_sertifikat_peserta, ('Sertifikat peserta tidak valid! Mohon dicek ulang!'), ['peserta']),
        (_check_fast_track, ('Peserta sudah pernah mengikuti fast track sebelumnya dan hasilnya tidak kompeten'), ['peserta'])
        #(_check_tanggal_kegiatan, ('Tidak bisa menambah peserta saat/setelah tanggal kegiatan!'), ['peserta'])
    ]

    @api.multi
    def action_attend(self):
        self.write({'state': 'attend'})

    @api.multi
    def action_absence(self):
        self.write({'state': 'absence'})        

    @api.multi
    def action_cancelled(self):
        self.write({'state': 'cancelled'})

    @api.multi
    def print_report_fr_apl_01(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_apl_01', data=data)

    @api.multi
    def print_report_fr_apl_02(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_apl_02', data=data)

    @api.multi
    def print_report_fr_apl_05(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_apl_05', data=data)

    @api.multi
    def print_report_fr_apl_09(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_apl_09', data=data)

    @api.multi
    def print_report_fr_ak_01(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ak_01', data=data)

    @api.multi
    def print_report_fr_ak_02(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ak_02', data=data)

    @api.multi
    def print_report_fr_ak_03(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ak_03', data=data)

    @api.multi
    def print_report_fr_ak_04(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ak_04', data=data)

    @api.multi
    def print_report_fr_ia_01(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ia_01', data=data)

    @api.multi
    def print_report_fr_ia_08(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ia_08', data=data)

    @api.multi
    def print_report_fr_ia_11(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_fr_ia_11', data=data)

    @api.multi
    def print_report_fr_mapa_01(self):
        url = ''
        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', self.id)])
        for p in peserta:
            filename = 'MAPA01-' + str(p.skema.bidang_uji_code) + str(p.skema.code)
            url = p.skema.mapa1 or ''
        print(filename)
        return {
            'type': 'ir.actions.act_url',
            #'url': 'https://drive.google.com/file/d/1ZsxHs94Sbwigv-4ZBEVuxwXzewzTPPT8/view?usp=sharing',
            'url': url,
            'target': 'new',
        }

    @api.multi
    def print_report_fr_mapa_02(self):
        url = ''
        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', self.id)])
        for p in peserta:
            filename = 'MAPA01-' + str(p.skema.bidang_uji_code) + str(p.skema.code)
            url = p.skema.mapa2 or ''
        return {
            'type': 'ir.actions.act_url',
            #'url': 'https://drive.google.com/file/d/1Xo-MQG6N0p7M4WXsKvKe5gfmamz4w9v3/view?usp=sharing',
            'url': url,
            'target': 'new',
        }

    @api.multi
    def print_report_surat_pernyataan(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_surat_pernyataan', data=data)

    @api.multi
    def print_report_paket_1(self):
        data = {}
        data_temp = {
            'peserta_id': self.id
        }
        data['form'] = data_temp
        return self.env['report'].get_action(self, 'sis_kegiatan.report_paket_01', data=data)

class SequencePenegasan(models.Model):
    _name = 'sis.kegiatan.penegasan.sequence'
    _inherit = 'mail.thread'
    _rec_name = 'no_urut'
    _description = 'Sequence Penegasan'

    tahun = fields.Char(string='Tahun', default='2018', track_visibility='onchange', required=True)
    no_urut = fields.Integer(string='No Urut', default=0, track_visibility='onchange', required=True)

class CancelLog(models.Model):
    _name = 'sis.kegiatan.cancel_log'
    _inherit = 'mail.thread'
    _rec_name = 'peserta'
    _description = 'History Log for Cancel / Reschedule Peserta'

    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", track_visibility='onchange')
    kegiatan_old = fields.Many2one('sis.kegiatan', string="Kegiatan Lama", track_visibility='onchange')
    kegiatan_new = fields.Many2one('sis.kegiatan', string="Kegiatan Baru", track_visibility='onchange')
    sesi_old = fields.Many2one('sis.kegiatan.sesi', string="Sesi Lama", track_visibility='onchange')
    sesi_new = fields.Many2one('sis.kegiatan.sesi', string="Sesi Baru", track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", track_visibility='onchange')
    type = fields.Selection([
        ('cancel', 'Gugur'),
        ('reschedule', 'Reschedule')], string="Tipe", track_visibility='onchange')
    hasil_uji = fields.Integer(string='Hasil Uji ID', track_visibility='onchange')
    pengawas = fields.One2many('sis.kegiatan.pengawas', 'kegiatan', string="Pengawas/Support", track_visibility='onchange')
