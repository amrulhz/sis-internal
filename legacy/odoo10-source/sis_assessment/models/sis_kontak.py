# -*- coding: utf-8 -*-

from odoo import models, fields, api, _

class PartnerTest(models.Model):
    _inherit = 'sis.kontak.partner'

    temp_assessment_count = fields.Integer(compute='_assessment_count', string='# Assessment')
    assessment_count = fields.Integer(string='Total Assessment')

    _order = 'assessment_count asc'

    @api.multi
    def _assessment_count(self):
        for each in self:
            if each.category == 'asesor':
                assessment_ids = self.env['sis.assessment'].sudo().search([('state','!=','cancelled'),
                                                                           '|',('asesor_1', '=', each.id),
                                                                           ('asesor_2', '=', each.id)])
            elif each.category == 'expert':
                assessment_ids = self.env['sis.assessment'].sudo().search([('state', '!=', 'cancelled'),  ('expert', '=', each.id)])
            else:
                continue

            each.temp_assessment_count = len(assessment_ids)
            querry = ''' UPDATE sis_kontak_partner set assessment_count = %s where id=%s '''%(len(assessment_ids), each.id)
            self._cr.execute(querry)

    @api.multi
    def assessment_view(self):
        self.ensure_one()
        domain = [
            ('state','!=','cancelled'),
            '|',
            ('asesor_1', '=', self.id),
            ('asesor_2', '=', self.id),
            ]
        return {
            'name': _('Assessment'),
            'domain': domain,
            'res_model': 'sis.assessment',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                           Buatlah Assessment...
                        </p>'''),
            'limit': 80
        }