from odoo import models, fields, api
import requests
import json
from datetime import datetime

class HasilUjiWizard(models.TransientModel):
    _name = 'sis.kegiatan.hasil_uji.wizard'

    def _default_kegiatan(self):
        return self.env['sis.kegiatan'].browse(self._context.get('active_id'))
    
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan", required=True, default=_default_kegiatan)
    state = fields.Selection([
        ('not_competent', 'Kompeten'),
        ('competent', 'Belum Kompeten')], string="Status Hasil")
    #hasil_uji = fields.One2many('sis.test.hasiluji', string="Hasil Uji")

    # @api.onchange('state')
    # def _cari_hasil_uji(self):
    #     if self.kegiatan and self.state:
    #         kegiatan_id = self.kegiatan
    #         state = self.state
    #         self.hasil_uji = self.env['sis.test.hasil_uji'].search([('kegiatan', '=', kegiatan_id),('state', '=', state)])
        
    @api.multi
    def _print_sk_komite(self):
        return self.env['report'].get_action(self, 'sis_kegiatan_test.laporan_sk_komite') 
        # return{}

    # @api.multi
    # def print_sk_komite(self):
    #     return self.env['report'].get_action(self, 'sis_test.laporan_sk_komite')