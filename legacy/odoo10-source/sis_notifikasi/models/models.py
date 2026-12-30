# -*- coding: utf-8 -*-

from odoo import models, fields, api

class Notifikasi(models.Model):
    _name = 'sis.notifikasi'
    _inherit = 'mail.thread'
    _description = 'Notifikasi'
    _order = 'name'

    name = fields.Char(string="Judul Notifikasi", track_visibility='onchange', required=True)
    description = fields.Text(string="Isi Notifikasi", track_visibility='onchange', required=True)
    type = fields.Char(string="Tipe Notifikasi", track_visibility='onchange', required=True)
    user = fields.Many2one('sis.kontak.partner', string="User", ondelete='restrict', track_visibility='onchange')
    pic = fields.Many2one('sis.kontak.pic_institusi', string="PIC", ondelete='restrict', track_visibility='onchange')
    tanggal = fields.Datetime(string="Tanggal Notifikasi", track_visibility='onchange', required=True)
    is_read = fields.Boolean(string='Read', track_visibility='onchange')

