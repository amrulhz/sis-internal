# -*- coding: utf-8 -*-

from odoo import models, fields, api, _

class PartnerTest(models.Model):
    _inherit = 'sis.kontak.partner'

    hasil_uji = fields.One2many('sis.test.hasil_uji', 'peserta_uji', string="Hasil Uji", track_visibility='onchange', store=True)

    @api.multi
    def _sertifikat_count(self):
        print self
        for each in self:
            sertifikat_ids = self.env['sis.test.sertifikat'].sudo().search([('peserta_uji', '=', each.id)])
            each.sertifikat_count = len(sertifikat_ids)

    @api.multi
    def sertifikat_view(self):
        self.ensure_one()
        domain = [
            ('peserta_uji', '=', self.id)]
        return {
            'name': _('Sertifikat'),
            'domain': domain,
            'res_model': 'sis.test.sertifikat',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah sertifikat...
                        </p>'''),
            'limit': 80,
            'context': "{'default_peserta_uji': %s}" % self.id
        }

    sertifikat_count = fields.Integer(compute='_sertifikat_count', string='# Sertifikat') 