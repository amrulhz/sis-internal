# -*- coding: utf-8 -*-

from odoo import models, fields, api, _
from datetime import datetime, date, timedelta

class Login(models.Model):
    _name = 'sis.kontak.login'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Riwayat Login'

    name = fields.Char(string="Riwayat Login", track_visibility='onchange', compute='_get_name')
    ip_address = fields.Char(string="Alamat IP", track_visibility='onchange')
    pic = fields.Many2one('sis.kontak.pic_institusi', string='Pengguna', ondelete='restrict', store=True)
    partner = fields.Many2one('sis.kontak.partner', string='Pengguna', ondelete='restrict', store=True)
    access_time = fields.Datetime(string="Waktu Akses", track_visibility='onchange', required=True)
    access_type = fields.Selection([('asesi', 'Asesi'),('pic', 'PIC')],track_visibility='onchange', string='Pengguna')
    category = fields.Selection([('login', 'Login'),('logout', 'Logout')],track_visibility='onchange', string='Akses')    

    @api.depends('ip_address')
    def _get_name(self):
        if self.access_type == "asesi":
            self.name = str(self.partner.name) + ' - ' + str(self.ip_address)

        if self.access_type == "pic":
            self.name = str(self.pic_institusi.name) + ' - ' + str(self.ip_address)