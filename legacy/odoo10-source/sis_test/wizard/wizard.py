
from odoo import models, fields, api
import requests
import json
from datetime import datetime, date
import base64

class Wizard(models.TransientModel):
    _name = 'sis.test.hasil_uji.wizard'
    
    @api.multi
    def approve_hasil_uji(self):
        active_ids = self._context.get('active_ids')
        for active_id in active_ids:
            hasil_ujis = self.env['sis.test.hasil_uji'].browse(active_id)
            for hasil_uji in hasil_ujis:
                hasil_uji.write({'is_approved': True})

    @api.multi
    def reject_hasil_uji(self):
        active_ids = self._context.get('active_ids')
        for active_id in active_ids:
            hasil_ujis = self.env['sis.test.hasil_uji'].browse(active_id)
            for hasil_uji in hasil_ujis:
                hasil_uji.write({'is_approved': False})

class WizardGenerateQRCode(models.TransientModel):
    _name = 'sis.test.sertifikat.generate.qr.wizard'

    def button_apply(self):
        active_ids = self._context.get('active_ids')
        for sertificate in self.env['sis.test.sertifikat'].browse(active_ids):
            print sertificate
            sertificate.generate_qr_code()

class WizardGenerateHash(models.TransientModel):
    _name = 'sis.test.sertifikat.generate.hash.wizard'

    def button_apply(self):
        active_ids = self._context.get('active_ids')
        for sertificate in self.env['sis.test.sertifikat'].browse(active_ids):
            print sertificate
            sertificate.generate_hash()