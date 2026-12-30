# -*- coding: utf-8 -*-
import datetime

from odoo import models, fields, api, _

import json
import logging
from odoo.exceptions import UserError, ValidationError

_logger = logging.getLogger(__name__)


class pts_integration_wa_test(models.Model):
    _name = 'pts_integration_wa_test.pts_integration_wa_test'
    _description = 'Whatsapp Integration Test'

    name = fields.Char('Nama')
    msisdn = fields.Char('Nomor')
    variabel1 = fields.Char('Variabel 1')
    variabel2 = fields.Char('Variabel 2')
    challenge = fields.Char('Challenge')
    time_limit = fields.Char('Time Limit')
    mode = fields.Selection([('sandbox', 'Sandbox'), ('production', 'Production')], string='Mode',
                            track_visibility='onchange', default=0)

    def test_send_wa(self):

        if not (self.mode and self.msisdn and self.variabel1 and self.variabel2):
            raise UserError(_('%s') % 'Silahkan isi field dibawah')
        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('active', '=', True), ('mode', '=', self.mode)], order='priority asc', limit=1
        )

        if not wa_channel:
            _logger.info('not found wa channel')
            raise UserError(_('%s') % 'Konfigurasi Whatsapp channel tidak ditemukan')
        else:
            _logger.info('wa channel %s' % wa_channel)

            # content with header
            # "content": {
            #     #         "button_param": {"url_param": "lspp.com"},
            #     #         "body_params": ["1", "2"],
            #     #         "header_params": ["blabla"]
            #     #     },
            # data = {"content": ["Verihubs", "Verihubs"], "msisdn": "6285156848628"}
            data = {"content": [self.variabel1, self.variabel2], "msisdn": self.msisdn, "lang_code": "id"}

            res = wa_channel.send_whatsapp(data)
            _logger.info("response %s", json.dumps(res))

            raise UserError(_('%s') % res)

    def test_send_otp(self):

        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('active', '=', True), ('mode', '=', self.mode)], order='priority asc', limit=1
        )

        if not wa_channel:
            _logger.info('not found wa channel')
            raise UserError(_('%s') % 'Konfigurasi Whatsapp channel tidak ditemukan')
        else:
            _logger.info('wa channel %s' % wa_channel)

            data = {
                "content": [self.variabel1],
                # "otp": "234123",
                "msisdn": self.msisdn,
                "challenge": self.challenge,
                "time_limit": self.time_limit,
                "lang_code": "id"
            }

            res = wa_channel.send_otp(data)
            _logger.info("response %s", json.dumps(res))

            raise UserError(_('%s') % res)

    def test_save_history(self):

        if not (self.mode and self.msisdn and self.variabel1 and self.variabel2):
            raise UserError(_('%s') % 'Silahkan isi field dibawah')

        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('active', '=', True), ('mode', '=', self.mode)], order='priority asc', limit=1
        )

        if not wa_channel:
            _logger.info('not found wa channel')
            raise UserError(_('%s') % 'Konfigurasi Whatsapp channel tidak ditemukan')
        else:
            _logger.info('wa channel %s' % wa_channel)

            # content with header
            # "content": {
            #     #         "button_param": {"url_param": "lspp.com"},
            #     #         "body_params": ["1", "2"],
            #     #         "header_params": ["blabla"]
            #     #     },
            # data = {"content": ["Verihubs", "Verihubs"], "msisdn": "6285156848628"}
            data = {"content": [self.variabel1, self.variabel2], "msisdn": self.msisdn, "lang_code": "id"}


            data_history = {
                "state" : "0",
                "provider_id" : wa_channel.id,
                "msg_from" : "Asesor",
                "msg_to" : "Asesi",
                "purpose" : "pemberitahuan",
                "create_date" : datetime.datetime.now(),
                "sent_date" : "",
                "receive_date" : "",
                "read_date" : "",
                "session_id" : "",
                "template_name" : "thank_you",
                "message":  json.dumps(data),
                "error_message":  "",
                "failed_date":  "",
            }
            _logger.info('data history :%s' % data_history )
            res = self.env['pts.wa.message'].create(data_history)
            self.env.cr.commit()
            # res = wa_channel.send_whatsapp(data)
            _logger.info("response %s , wa history tersimpan", res)
            if res:
                raise UserError(_('%s') % 'Message tersimpan')
