# -*- coding: utf-8 -*-

from odoo import models, fields, api, _
from datetime import datetime
from random import randint

class PengawasKegiatan(models.Model):
    _name = 'sis.kegiatan.pengawas'
    _inherit = 'sis.kegiatan.pengawas'

    auth_code_1 = fields.Char(string="Kode Otorisasi 1", size=9, default=lambda self: self._get_auth_code_1(), track_visibility="onchange", help="Kode Otorisasi Pengawas untuk verifikasi pendaftaran peserta uji")
    auth_code_2 = fields.Char(string="Kode Otorisasi 2", size=9, default=lambda self: self._get_auth_code_2(), track_visibility="onchange", help="Kode Otorisasi Pengawas untuk validasi peserta uji pada saat ujian sedang berlangsung")
    auth_code_3 = fields.Char(string="Kode Otorisasi 3", size=9, default=lambda self: self._get_auth_code_3(), track_visibility="onchange", help="Kode Otorisasi Pengawas untuk validasi peserta uji pada saat ujian sedang berlangsung dan peserta pindah pc/laptop")

    def _generate_auth_code(self, n):
        range_start = 10**(n-1)
        range_end = (10**n)-1
        num = randint(range_start, range_end)
        rand_num = '{:06}'.format(num)

        year = str(datetime.now().year)
        no_year = year[2:]

        ac = str(no_year) + '-' + str(rand_num)

        return ac

    def _check_exist_auth_code(self, auth_code, auth_type):
        if auth_type == 1:
            exist_auth_code = self.env['sis.kegiatan.pengawas'].search([('auth_code_1','=',auth_code)],limit=1)
        elif auth_type == 2:
            exist_auth_code = self.env['sis.kegiatan.pengawas'].search([('auth_code_2','=',auth_code)],limit=1)
        elif auth_type == 3:
            exist_auth_code = self.env['sis.kegiatan.pengawas'].search([('auth_code_3','=',auth_code)],limit=1)
        if not exist_auth_code or exist_auth_code == '' :
            return False
        else:
            return True

    @api.depends('name', 'kegiatan')
    def _check_exist_pengawas(self):
        for r in self:
            exist_pengawas_kegiatan = self.env['sis.kegiatan.pengawas'].search([('name','=',r.name), ('kegiatan','=',r.kegiatan.id), ('id', '!=', r.id)],limit=1)
            if exist_pengawas_kegiatan:
                r.auth_code_1 = exist_pengawas_kegiatan.auth_code_1
                r.auth_code_2 = exist_pengawas_kegiatan.auth_code_2
    
    @api.model  
    def _get_auth_code_1(self):
        ac = ''
        if not self.auth_code_1 or self.auth_code_1 == '':
            while True:
                ac = self._generate_auth_code(6)
                exist_code = self._check_exist_auth_code(ac, 1)
                if not exist_code:
                    break
        return ac

    @api.model  
    def _get_auth_code_2(self):
        ac = ''
        if not self.auth_code_2 or self.auth_code_2 == '':
            while True:
                ac = self._generate_auth_code(6)
                exist_code = self._check_exist_auth_code(ac, 2)
                if not exist_code:
                    break
        return ac

    @api.model
    def _get_auth_code_3(self):
        ac = ''
        if not self.auth_code_3 or self.auth_code_3 == '':
            while True:
                ac = self._generate_auth_code(6)
                exist_code = self._check_exist_auth_code(ac, 2)
                if not exist_code:
                    break
        return ac


class PengawasPeserta(models.Model):
    _name = 'sis.kegiatan.peserta'
    _inherit = 'sis.kegiatan.peserta'

    validated_by = fields.Many2one('sis.kegiatan.pengawas', string="Validasi Peserta oleh?", track_visibility='onchange')
    verified_by = fields.Many2one('sis.kegiatan.pengawas', string="Verifikasi Kehadiran oleh?", track_visibility='onchange')
    ip_address = fields.Char(string="Alamat IP", help="Alamat IP Peserta Uji", track_visibility='onchange')
    mac_address = fields.Char(string="MAC Address", help="MAC Address Peserta Uji", track_visibility='onchange')
    is_being_taken = fields.Boolean(string="Sedang ikut?", help="Peserta sedang ikut uji kompetensi?", track_visibility='onchange')
    is_taken = fields.Boolean(string="Sudah ikut?", help="Peserta telah ikut uji kompetensi?", track_visibility='onchange')
    is_valid = fields.Boolean(string="Peserta Valid?", help="Apakah status peserta uji valid?", track_visibility='onchange')
    is_e_test = fields.Boolean(string="Metode Uji E-Test", help='Apakah Metode Uji secara E-Test?', compute="_get_depends_metode_uji", store=True)

    sesi_start_time = fields.Float(string="Waktu Mulai", compute="_get_start_time", store=True)
    tz_tuk = fields.Char(string="Zona Waktu Tempat Uji Kompetensi", compute="_get_tz_tuk", store=True)

    @api.depends('kegiatan')
    def _get_tz_tuk(self):
        for r in self:
            if r.kegiatan:
                r.tz_tuk = r.kegiatan.tuk.zona_waktu

    @api.depends('sesi')
    def _get_start_time(self):
        for r in self:
            if r.sesi:
                r.sesi_start_time = r.sesi.waktu_uji_mulai

    @api.depends('metode_uji')
    def _get_depends_metode_uji(self):
        for r in self:
            if r.metode_uji != 'E-Test':
                r.is_e_test = False
            else:
                r.is_e_test = True
