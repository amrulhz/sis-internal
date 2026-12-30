import datetime

from odoo import models, fields, api
import json
import logging

_logger = logging.getLogger(__name__)


class WhatsappIntegrationApi(models.Model):
    _name = 'sis.wa.integration.api'
    _description = 'SIS Whatsapp Integration API'

    @api.model
    def send_wa_message(self, data):
        _logger.info("send_wa_message")

        if not data['mode']:
            return 'parameter mode tidak ditemukan'
        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('active', '=', True), ('mode', '=', data['mode'])], order='priority asc', limit=1
        )

        if not wa_channel:
            _logger.info('not found wa channel')
            return 'Konfigurasi Whatsapp channel tidak ditemukan'
        else:
            _logger.info('wa channel %s' % wa_channel)

            # content with header
            # "content": {
            #     #         "button_param": {"url_param": "lspp.com"},
            #     #         "body_params": ["1", "2"],
            #     #         "header_params": ["blabla"]
            #     #     },
            # data = {"content": ["Verihubs", "Verihubs"], "msisdn": "6285156848628"}
            data = {"content": data["content"], "msisdn": data["msisdn"], "lang_code": "id"}

            res = wa_channel.send_whatsapp(data)
            _logger.info("response %s", json.dumps(res))
            return res

    @api.model
    def save_wa_message(self, data):
        _logger.info("save_wa_message")

        if not data['mode']:
            return 'parameter mode tidak ditemukan'
        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('active', '=', True), ('mode', '=', data['mode'])], order='priority asc', limit=1
        )

        if not wa_channel:
            _logger.info('not found wa channel')
            return 'Konfigurasi Whatsapp channel tidak ditemukan'
        else:
            _logger.info('wa channel %s' % wa_channel)

            data = {"content": data["content"], "msisdn": data["msisdn"], "lang_code": "id"}

            data_history = {
                "state": "0",
                "provider_id": wa_channel.id,
                "msg_from": "Asesor",
                "msg_to": "Asesi",
                "purpose": "pemberitahuan",
                "create_date": datetime.datetime.now(),
                "sent_date": "",
                "receive_date": "",
                "read_date": "",
                "session_id": "",
                "template_name": "thank_you",
                "message": json.dumps(data),
                "error_message": "",
                "failed_date": "",
            }
            _logger.info('data history :%s' % data_history)
            res = self.env['pts.wa.message'].create(data_history)
            self.env.cr.commit()
            # res = wa_channel.send_whatsapp(data)
            _logger.info("response %s , wa history tersimpan", res)

            return res.id

    @api.model
    def wa_callback(self, data):
        _logger.info("send_wa_message")
        _logger.info("wa_calback data %s", json.dumps(data))

        if all(k in data for k in ("session_id", "status")):
            wa_history = self.env['pts.wa.message'].search([('session_id', '=', data["session_id"])])
            if wa_history:
                wa_history.write({'state': data['status']})
                if data["status"] == '1':
                    wa_history.write({'sent_date': datetime.datetime.now()})
                if data["status"] == '2':
                    wa_history.write({'receive_date': datetime.datetime.now()})
                if data["status"] == '3':
                    wa_history.write({'read_date': datetime.datetime.now()})
                if data["status"] == '6':
                    wa_history.write({'failed_date': datetime.datetime.now()})
                    wa_history.write({'error_message': 'Whatsapp cannot send Message to destination number.'})
                if data["status"] == '7':
                    wa_history.write({'failed_date': datetime.datetime.now()})
                    wa_history.write({'error_message': 'Verihubs cannot reach WhatsApp.'})

        return data
