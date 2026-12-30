# -*- coding: utf-8 -*-
from odoo import models, fields, api

class Dokumen(models.Model):
    _name = 'sis.kontak.dokumen'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Dokumen'

    partner = fields.Many2one('sis.kontak.partner', string='User', ondelete='restrict', store=True)
    name = fields.Char(string='Nama Dokumen', required=True, track_visibility='onchange')
    url = fields.Char(string='Lokasi Dokumen', required=True, track_visibility='onchange')
    description = fields.Text(string='Keterangan Dokumen', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    