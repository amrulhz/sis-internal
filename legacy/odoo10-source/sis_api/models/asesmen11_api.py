# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen11Api(models.Model):
    _name = 'sis.asesmen11.api'
    _description = 'SIS Asesmen11 API'

    ### FROM 7B - UMPAN BALIK
    @api.model
    def get_umpan_balik(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_feedback = self._get_feedback_data(id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id)
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id)
                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'feedbacks': data_feedback,
                    'feedbackNotes': a.feedback_comment or '',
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
    def post_umpan_balik(self, user_type, user_id, params=None):
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    # update feedback
                    if 'feedbacks' in params:
                        for f in params['feedbacks']:
                            data_feedback = self.env['sis.asesmen.feedback'].search([('id', '=', f['id'])])
                            for df in data_feedback:
                                if 'isChecked' in f:
                                    if f['isChecked']:
                                        is_competent = 1
                                    else:
                                        is_competent = 2
                                    df.write({'is_competent': is_competent})
                                if 'notes' in f:
                                    df.write({'note': f['notes']})
                    # update asesmen
                    for a in asesmen:
                        if user_type == 'asesi':
                            if 'currentAsesiStep' in params:
                                a.write({'current_asesi_step': params['currentAsesiStep']})
                            if 'feedbackNotes' in params:
                                a.write({'feedback_comment': params['feedbackNotes']})
                        else: # asesor
                            if 'currentAsesorStep' in params:
                                a.write({'current_asesor_step': params['currentAsesorStep']})
                    return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data feedback, gagal.')

    def _get_feedback_data(self, asesmen_id=None):
        data_feedback = []
        feedbacks = self.env['sis.asesmen.feedback'].search([('asesmen', '=', asesmen_id)])
        if feedbacks:
            for f in feedbacks:
                if f.is_competent == 1:
                    is_competent = True
                elif f.is_competent == 2:
                    is_competent = False
                else:
                    is_competent = ''

                data_temp = {
                    'id': f.id,
                    'name': f.component or '',
                    'isChecked': is_competent,
                    'notes': f.note or '',
                }
                data_feedback.append(data_temp)
        else:
            # kalau belum ada record feedback, maka create dan get dari record yang baru terbentuk
            # create feedback
            feedbacks = self.env['sis.md.assessment_feedback_question'].search([('active', '=', True)])
            for f in feedbacks:
                data_temp = {
                    'component': f.name or '',
                    'asesmen': asesmen_id
                }
                self.env['sis.asesmen.feedback'].create(data_temp)
            # get feedback
            feedbacks = self.env['sis.asesmen.feedback'].search([('asesmen', '=', asesmen_id)])
            for f in feedbacks:
                data_temp = {
                    'id': f.id,
                    'name': f.component,
                    'isChecked': '',
                    'notes': '',
                }
                data_feedback.append(data_temp)

        return data_feedback