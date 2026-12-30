import json

from odoo import fields, models, api
import logging

_logger = logging.getLogger(__name__)

class MessageHistory(models.Model):
    _name = 'pts.wa.message'
    _inherit = "mail.thread"
    _description = 'Whatsapp Message and Log History'
    _rec_name = "purpose"

    state = fields.Selection(
        string='Status',
        # selection=[('draft', 'Draft'),
        #            ('sent', 'Sent'),
        #            ('delivered', 'Delivered'),
        #            ('read', 'Read'),
        #            ('request_error', 'Request Error'),
        #            ('failed', 'Failed'),
        #            ],
        selection=[('0', 'Draft'),
                   ('1', 'Sent'),
                   ('2', 'Delivered'),
                   ('3', 'Read'),
                   ('6', 'Failed'),
                   ('7', 'Request Error'),
                   ],
        required=False, default='draft', track_visibility='onchange')

    provider_id = fields.Many2one(
        comodel_name='pts.whatsapp_integration',
        string='Provider',
        required=False, readonly=True)
    msg_from = fields.Char(
        string='Dari',
        required=False, track_visibility='onchange')
    msg_to = fields.Char(
        string='Penerima',
        required=False, track_visibility='onchange')
    purpose = fields.Char(
        string='Perihal',
        required=False, track_visibility='onchange')
    create_date = fields.Datetime(
        string='Tanggal Dibuat',
        readonly=True, track_visibility='onchange')
    sent_date = fields.Datetime(
        string='Tanggal Dikirim',
        readonly=True, track_visibility='onchange')
    receive_date = fields.Datetime(
        string='Tanggal Diterima',
        readonly=True, track_visibility='onchange')
    read_date = fields.Datetime(
        string='Tanggal Dibaca',
        readonly=True, track_visibility='onchange')
    session_id = fields.Char(
        string='Session ID',
        required=False, track_visibility='onchange')
    template_name = fields.Char(
        string='Template Name',
        required=False, track_visibility='onchange')
    message = fields.Text(
        string="Pesan",
        required=False, track_visibility='onchange')
    error_message = fields.Char(
        string='Pesan Gagal',
        required=False, track_visibility='onchange')
    failed_date = fields.Datetime(
        string='Tanggal Gagal',
        readonly=True, track_visibility='onchange')

    @api.model
    def create(self, vals):
        history = super(MessageHistory, self).create(vals)

        _logger.info("Message History created %s " % json.dumps(history.id))

        wa_channel = self.env['pts.whatsapp_integration'].search(
            [('id', '=', history.provider_id.id)])

        if wa_channel:
            _logger.info("history message %s" % history.message)
            wa_data = json.loads(history.message)
            send_ret = wa_channel.send_whatsapp(wa_data)
            _logger.info("send return %s" % json.dumps(send_ret))
            if "session_id" in send_ret:
                history.write({'session_id': send_ret['session_id']})

        return history

