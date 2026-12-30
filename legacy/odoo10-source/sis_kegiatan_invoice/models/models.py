# -*- coding: utf-8 -*-

from odoo import models, fields, api, _

class KegiatanInvoice(models.Model):
    _inherit = 'sis.kegiatan'
    
    def _get_default_currency_id(self):
        return self.env.user.company_id.currency_id.id    

    #tagihan = fields.One2many('sis.invoice', 'kegiatan', string="Tagihan", track_visibility='onchange', store=True)

    @api.multi
    def _tagihan_count(self):
        for each in self:
            tagihan_ids = self.env['sis.invoice'].sudo().search([('kegiatan', '=', each.id)])
            each.tagihan_count = sum(tagihan['total_setelah_pajak'] for tagihan in tagihan_ids)

    @api.multi
    def tagihan_view(self):
        self.ensure_one()
        domain = [
            ('kegiatan', '=', self.id)]
        return {
            'name': _('Tagihan'),
            'domain': domain,
            'res_model': 'sis.invoice',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah tagihan...
                        </p>'''),
            'limit': 80,
            'context': "{'default_kegiatan': '%s'}" % self.id
        }

    currency_id = fields.Many2one('res.currency', 'Mata Uang', default=_get_default_currency_id, required=True)
    tagihan_count = fields.Monetary(currency_field='currency_id', compute='_tagihan_count', readonly=True, string='# Tagihan') 