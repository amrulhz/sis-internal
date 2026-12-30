# -*- coding: utf-8 -*-
from string import upper

from odoo import models, fields, api, _
import requests
import json
import logging
from odoo.exceptions import UserError, ValidationError

_logger = logging.getLogger(__name__)


class WhatsappIntegration(models.Model):
    _name = 'pts.whatsapp_integration'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Whatsapp Integration'

    name = fields.Char(string="Nama", required=True, track_visibility='onchange', copy=False)
    priority = fields.Integer(string='Priority', track_visibility='onchange')
    provider = fields.Selection([('verihubs', 'Verihubs'), ('nexmo', 'Nexmo')], string='Provider', required=True,
                                track_visibility='onchange')
    mode = fields.Selection([('sandbox', 'Sandbox'), ('production', 'Production')], string='Mode',
                            track_visibility='onchange')
    app_id = fields.Char('App ID', track_visibility='onchange')
    app_key = fields.Char('App Key', track_visibility='onchange')
    main_url = fields.Char('Main URL', track_visibility='onchange')
    # status = fields.Boolean()
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    callback_url = fields.Char('Callback URL', track_visibility='onchange')

    message_url = fields.Char('Send Message URL', track_visibility='onchange')
    otp_send_url = fields.Char('Send OTP URL', track_visibility='onchange')
    otp_verify_url = fields.Char('Verify OTP URL', track_visibility='onchange')
    session_message_url = fields.Char('Send Session Message URL', track_visibility='onchange')
    bulk_message_url = fields.Char('Send Bulk Message URL', track_visibility='onchange')

    template_url = fields.Char('Get Templates URL', track_visibility='onchange')

    get_blocked_numbers_url = fields.Char('Get Blocked Numbers URL', track_visibility='onchange')
    set_blocked_numbers_url = fields.Char('Set Blocked Numbers URL', track_visibility='onchange')
    remove_blocked_numbers_url = fields.Char('Remove Blocked Numbers URL', track_visibility='onchange')

    _sql_constraints = [
        ('name_uniq', 'unique(name)', 'Name names must be unique !'),
        # ('priority_unique', 'unique(priority,provider)', 'priority must be unique per provider')
    ]

    @api.multi
    def copy(self, default=None):
        self.ensure_one()
        default = dict(default or {})
        default.setdefault('name', _("%s (copy)") % (self.name or ''))
        # default.setdefault('priority', _("%d") % (self.priority or 0))
        return super(WhatsappIntegration, self).copy(default)


    def __str__(self):
        return self.name + "-" + self.mode

    def test_network(self):

        data = {}
        endpoint = self.message_url
        payload = {
            "content": ["Verihubs", "Verihubs"],
            "msisdn": "085156848628",
            "lang_code": "en"
            # "callback_url": self.callback_url if self.callback_url else ""
        }

        if self.callback_url:
            payload["callback_url"] = self.callback_url

        if self.mode == 'sandbox':
            base_url = self.main_url
        else:
            base_url = self.main_url

        url = base_url + endpoint

        data["payload"] = payload
        data["app_key"] = self.app_key
        data["app_id"] = self.app_id
        data["url"] = url
        data["method"] = 'POST'
        res = self.send(data)
        response = json.loads(str(res))
        _logger.info("response %s", json.dumps(res))

        message = response.get("message", "")

        raise UserError(_('%s') % message)

    @staticmethod
    def send(data):

        # fields_to_validate = {'method': data["method"], 'url': data["url"]}
        # any_empty = not all(fields_to_validate.values())
        # if any_empty:
        #     raise ValidationError('Kesalahan di pengaturan Whatsapp')

        method = upper(data["method"])

        headers = {
            "accept": "application/json",
            "App-ID": data["app_id"],
            "API-Key": data["app_key"],
            "Content-Type": "application/json"
        }

        _logger.info("url : %s", data["url"])
        _logger.info("method : %s", method)
        _logger.info("payload : %s", json.dumps(data["payload"]))
        _logger.info("header : %s", json.dumps(headers))

        if method == 'POST':
            _logger.info("POST : %s", json.dumps(headers))
            response = requests.post(data["url"], json=data["payload"], headers=headers)
        else:
            _logger.info("GET : %s", json.dumps(headers))
            response = requests.get(data["url"], json=data["payload"], headers=headers)

        content = str(response.text)
        return content

    @api.multi
    def send_whatsapp(self, data):
        self.ensure_one()

        fields_to_validate = {'msisdn': data["msisdn"]}
        any_empty = not all(fields_to_validate.values())
        if any_empty:
            return 'parameter tidak lengkap'

        endpoint = self.message_url

        # payload sample

        # payload = {
        #     "content": ["Verihubs", "Verihubs"],
        #     "msisdn": "085156848628",
        #     "lang_code": "en"
        # }

        # sample payload with template
        # payload = {
        #     "content": {
        #         "button_param": {"url_param": "lspp.com"},
        #         "body_params": ["1", "2"],
        #         "header_params": ["blabla"]
        #     },
        #     "msisdn": "6285156848628",
        #     "lang_code": "en",
        #     "template_name": "product_thankyou"
        # }

        payload = {i: data[i] for i in data}
        # payload = {
        #     "content": data["content"],
        #     "msisdn": data["msisdn"],
        #     "lang_code": data["lang_code"]
        #     # "callback_url": self.callback_url if self.callback_url else ""
        # }

        if self.callback_url:
            payload["callback_url"] = self.callback_url

        if self.mode == 'sandbox':
            base_url = self.main_url
        else:
            base_url = self.main_url

        url = base_url + endpoint
        data["payload"] = payload
        data["app_key"] = self.app_key
        data["app_id"] = self.app_id
        data["url"] = url
        data["method"] = 'POST'

        res = self.send(data)
        response = json.loads(str(res))
        _logger.info("response %s", json.dumps(res))

        return response

    @api.multi
    def send_otp(self, data):
        # sample payload

        # url = "https://api.verihubs.com/v1/whatsapp/otp/send"

        # payload = {
        #     "content": ["Verihubs"],
        #     "otp": "234123",
        #     "msisdn": "62839102839",
        #     "challenge": "update_account",
        #     "time_limit": "300",
        #     "lang_code": "en"
        # }

        self.ensure_one()

        fields_to_validate = {'msisdn': data["msisdn"]}
        any_empty = not all(fields_to_validate.values())
        if any_empty:
            return 'parameter tidak lengkap'

        endpoint = self.otp_send_url

        payload = {i: data[i] for i in data}
        # payload = {
        #     "content": data["content"],
        #     "msisdn": data["msisdn"],
        #     "lang_code": "en"
        #     # "callback_url": self.callback_url if self.callback_url else ""
        # }

        if self.callback_url:
            payload["callback_url"] = self.callback_url

        if self.mode == 'sandbox':
            base_url = self.main_url
        else:
            base_url = self.main_url

        url = base_url + endpoint
        data["payload"] = payload
        data["app_key"] = self.app_key
        data["app_id"] = self.app_id
        data["url"] = url
        data["method"] = 'POST'

        res = self.send(data)
        response = json.loads(str(res))
        _logger.info("response %s", json.dumps(res))

        # message = response.get("message", "")

        return response

        # @api.multi
        # def send_otp_verify(self):
        # sample payload

        # url = "https://api.verihubs.com/v1/whatsapp/otp/verify"

        # payload = {
        #     "msisdn": "62839102839",
        #     "challenge": "update_account",
        #     "otp": "1790"
        # }

    @api.multi
    def my_action(self):
        return {
            "type": "ir.actions.act_window",
            "res_model": "my_module.my_model",
            "views": [[False, "form"]],
            "res_id": self.id,
            "target": "main",
            "context": {'show_message': True},
        }
