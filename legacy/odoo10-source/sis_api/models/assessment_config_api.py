import json

from odoo import fields, models, api
import logging

_logger = logging.getLogger(__name__)


class AssessmentConfigApi(models.Model):
    _name = 'sis.assessment.config.api'
    _description = 'Assessment Config APi'

    @api.model
    def get_assessment_config(self, params):

        if not params['schemeId']:
            return self._general_return(400, 'RPC:Parameter schemeId tidak ditemukan.')
        if not params['metodeUji']:
            return self._general_return(400, 'RPC:Parameter metodeUji tidak ditemukan.')

        # search sign config
        sign_config = self.env['sis.assessment.config.sign'].search_read(
            [('active', '=', True), ('asessment_purpose_id', '=', int(params['metodeUji'])),
             ('skema_sertifikasi_id', '=', int(params['schemeId']))], ['id', 'signature_options'], limit=1
        )
        data = {}
        _logger.info("sign config %s" % sign_config)
        if sign_config:
            data['sign'] = sign_config

        # search max days
        days_config = self.env['sis.assessment.config.max_day'].sudo().search_read(
            [('active', '=', True), ('asessment_purpose_id', '=', int(params['metodeUji'])),
             ('skema_sertifikasi_id', '=', int(params['schemeId']))], ['id', 'days_options', 'max_days']
        )

        _logger.info("days config %s" % str(days_config))
        if days_config:
            data['max_days'] = days_config

        meta = {}
        return self._general_return(200, 'success', data, meta)

    @staticmethod
    def _general_return(code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }
