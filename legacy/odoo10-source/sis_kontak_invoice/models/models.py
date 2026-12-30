# -*- coding: utf-8 -*-

from odoo import models, fields, api, _

class InstitusiInvoice(models.Model):
    _inherit = 'sis.kontak.institusi'

    skema_pajak = fields.Many2one('sis.invoice.skema_pajak', string="Skema Pajak", track_visibility='onchange', store=True)
