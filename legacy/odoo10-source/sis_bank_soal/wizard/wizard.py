from odoo import models, fields, api

class WizardSkemaUji(models.TransientModel):
    _name = 'sis.bs.wizard_skema_uji'

    def _default_skema_uji(self):
        return self.env['sis.bs.skema_uji'].browse(self._context.get('active_id'))

    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", required=True, default=_default_skema_uji)
    pertanyaan = fields.Many2one('sis.bs.pertanyaan', string="Pertanyaan")

    @api.multi
    def tambah_pertanyaan(self):
        self.skema_uji.pertanyaan |= self.pertanyaan
        return {}