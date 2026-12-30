# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen12Api(models.Model):
    _name = 'sis.asesmen12.api'
    _description = 'SIS Asesmen12 API'

    ### FROM 7C - BANDING
    @api.model
    def get_banding(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '6c')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '6c')
                data_banding = self._get_banding_data(id)
                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'isConsider': a.is_objection or False,
                    'questionAnswers': data_banding,
                    'reason': a.objective_reason or '',
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_banding(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    # update banding
                    if 'questionAnswers' in params:
                        data_banding = self.env['sis.asesmen.objection'].search([('asesmen', '=', id)]).unlink()
                        for q in params['questionAnswers']:
                            data_temp = {
                                'question': q['question'] or '',
                                'option': q['isAnswer'] or False,
                                'asesmen': id
                            }
                            self.env['sis.asesmen.objection'].create(data_temp)

                    if user_type == 'asesi':
                        if 'currentAsesiStep' in params:
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                        if 'asesiSign' in params:
                            a.write({'signature_asesi_6c': params['asesiSign']})
                            a.write({'signature_asesi_6c_date': today})
                        if 'isConsider' in params:
                            a.write({'is_objection': params['isConsider']})
                        if 'reason' in params:
                            a.write({'objective_reason': params['reason']})
                        if 'action' in params:
                            if params['action'] == 'submit':
                                a.write({'asesi_completed': True})
                    else: # asesor
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data banding, gagal.')

    def _get_banding_data(self, asesmen_id=None):
        data_banding = []
        bandings = self.env['sis.asesmen.objection'].search([('asesmen', '=', asesmen_id)])
        if bandings:
            for b in bandings:
                data_temp = {
                    'id': b.id,
                    'question': b.question or '',
                    'isAnswer': b.option or False
                }
                data_banding.append(data_temp)
        else:
            data_banding = [
                {
                    'question': 'Apakah Proses Banding dijelaskan kepada Anda?',
                    'isAnswer': ''
                },
                {
                    'question': 'Apakah Anda telah mendiskusikan Banding dengan Asesor?',
                    'isAnswer': ''
                },
                {
                    'question': 'Apakah Anda mau melibatkan "orang lain" membantu Anda dalam Proses Banding?',
                    'isAnswer': ''
                }
            ]

        return data_banding