# -*- coding: utf-8 -*-

from odoo import models, fields, api

class Tuk(models.Model):
    _name = 'sis.md.tuk'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Tempat Uji Kompetensi'

    name = fields.Char(string="Nama", required=True, track_visibility='onchange')
    kode = fields.Char(string="Kode", required=True, track_visibility='onchange')
    address1 = fields.Char(string="Address 1", required=True, track_visibility='onchange')
    address2 = fields.Char(string="Address 2", track_visibility='onchange')
    kota = fields.Many2one('sis.md.kota', string='Kota', track_visibility='onchange', ondelete='restrict', required=True)
    provinsi = fields.Many2one('sis.md.provinsi', string='Provinsi', track_visibility='onchange', ondelete='restrict', required=True)
    kode_pos = fields.Char(string="Kode Pos", size=6, track_visibility='onchange')
    telepon = fields.Char(string="No Telepon", size=20, required=True, track_visibility='onchange')
    fax = fields.Char(string="No Fax", size=20, track_visibility='onchange')
    no_sk = fields.Char(string="No SK Penetapan", required=True, track_visibility='onchange')
    zona_waktu = fields.Selection([('WIB', 'Waktu Indonesia Barat'),('WITA', 'Waktu Indonesia Tengah'),('WIT', 'Waktu Indonesia Timur')], required=True, track_visibility='onchange',help="Zona waktu terkait Tempat Uji Kompetensi")
    tanggal_tuk = fields.Datetime(string="Tanggal TUK", required=True, track_visibility='onchange')
    total_kuota = fields.Integer(string="Total Kuota", required=True, track_visibility='onchange')
    ruang_tuks = fields.One2many('sis.md.ruang_tuk', 'tuk_id', string="Ruang TUK", track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    # untuk mengakomodir migrasi dari sistem saat ini
    group_ID = fields.Char(string="Group ID")

    # def _check_kode_numeric(self):
    #     for obj in self:
    #         if not obj.kode.isdigit():
    #             return False
    #     return True

    #_constraints = [(_check_kode_numeric, ('Kode TUK harus dalam format angka!'), ['kode'])]

class RuangTuk(models.Model):
    _name = 'sis.md.ruang_tuk'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _order = 'name'
    _description = 'Ruang TUK'

    name = fields.Char(string="Nama Ruangan", required=True)
    kapasitas = fields.Integer(string="Kapasitas (orang)", required=True)
    ukuran = fields.Char(string="Ukuran", required=True)
    tuk_id = fields.Many2one('sis.md.tuk', ondelete='cascade', string="Tempat Uji Kompetensi", required=True)