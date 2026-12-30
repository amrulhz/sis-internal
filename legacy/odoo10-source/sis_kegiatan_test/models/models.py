# -*- coding: utf-8 -*-

from odoo import models, fields, api, _

class KegiatanTest(models.Model):
    _inherit = 'sis.kegiatan'

    hasil_uji = fields.One2many('sis.test.hasil_uji', 'kegiatan', string="Hasil Uji", track_visibility='onchange', store=True)

    @api.multi
    def _hasil_uji_count(self):
        for each in self:
            hasil_uji_ids = self.env['sis.test.hasil_uji'].sudo().search([('kegiatan', '=', each.id)])
            each.hasil_uji_count = len(hasil_uji_ids)

    @api.multi
    def hasil_uji_view(self):
        self.ensure_one()
        domain = [
            ('kegiatan', '=', self.id)]
        return {
            'name': _('Hasil Uji'),
            'domain': domain,
            'res_model': 'sis.test.hasil_uji',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah hasil uji...
                        </p>'''),
            'limit': 80,
            'context': "{'default_kegiatan': '%s'}" % self.id
        }
    
    hasil_uji_count = fields.Integer(compute='_hasil_uji_count', readonly=True, string='# Hasil Uji') 