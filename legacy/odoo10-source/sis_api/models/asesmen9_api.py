# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen9Api(models.Model):
    _name = 'sis.asesmen9.api'
    _description = 'SIS Asesmen9 API'

    ### FROM 6B
    @api.model
    def get_pertanyaan_wawancara(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_cvp = []
        data_wawancara = []
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '5b')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '5b')
                total_question, total_correct, is_hu_competent = self.env['sis.asesmen.api']._get_etest_total(a.peserta.id, a.kegiatan.id, a.skema_sertifikasi.id)

                # data cvp
                competency_evident = self.env['sis.asesmen.competency_evident'].search([('asesmen', '=', id)])
                if competency_evident:
                    for c in competency_evident:
                        data_temp = {
                            'id': c.id or '',
                            'name': c.name or '',
                            'fileUrl': c.bukti_relevan_link or ''
                        }
                        data_cvp.append(data_temp)
                else:
                    cvp = self.env['sis.asesmen.cvp'].search([('asesmen', '=', id)])
                    for c in cvp:
                        data_temp = {
                            'id': c.id or '',
                            'name': c.document or '',
                            'fileUrl': c.bukti_relevan_link or ''
                        }
                        data_cvp.append(data_temp)
                        self.env['sis.asesmen.competency_evident'].create(
                            {
                                'is_competent': c.is_competent,
                                'name': c.document or '',
                                'bukti_relevan_link': c.bukti_relevan_link,
                                'asesmen': id
                            }
                        )

                # data wawancara
                wawancara = self.env['sis.asesmen.interview_question'].search([('asesmen', '=', id)])
                if wawancara:
                    for w in wawancara:
                        is_competent = ''
                        if w.is_competent == 1:
                            is_competent = True
                        elif w.is_competent == 2:
                            is_competent = False

                        data_temp = {
                            'id': w.id,
                            'question': w.question or '',
                            'answer': w.answer or '',
                            'isCompetent': is_competent
                        }
                        data_wawancara.append(data_temp)
                else:
                    #cvp = self.env['sis.asesmen.cvp'].search([('asesmen', '=', id)])
                    asesmen_question = self.env['sis.md.assessment_interview_question'].search([
                        ('id_schema', '=', a.skema_sertifikasi.id), ('sector', '=', a.sector)
                    ])
                    for aq in asesmen_question:
                        data_temp = {
                            'id': aq.id or '',
                            'question': aq.name or '',
                            'answer': '',
                            'isCompetent': '',
                            'asesmen': id
                        }
                        #data_wawancara.append(data_temp)
                        self.env['sis.asesmen.interview_question'].create(data_temp)

                    wawancara = self.env['sis.asesmen.interview_question'].search([('asesmen', '=', id)])
                    for w in wawancara:
                        data_temp = {
                            'id': w.id,
                            'question': w.question or '',
                            'answer': w.answer or '',
                            'isCompetent': w.is_competent or ''
                        }
                        data_wawancara.append(data_temp)

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'portfolioDoc': data_cvp,
                    'wawancara': data_wawancara,
                    'totalCorrectAnswer': total_correct or '',
                    'totalQuestion': total_question or '',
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
    def post_pertanyaan_wawancara(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    if user_type == 'asesi':
                        if 'currentAsesiStep' in params:
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                        if 'asesiSign' in params:
                            a.write({'signature_asesi_5b': params['asesiSign']})
                            a.write({'signature_asesi_5b_date': today})
                    else: # asesor
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_5b': params['asesorSign']})
                            a.write({'signature_asesor_5b_date': today})
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})

                    if 'wawancara' in params:
                        for pw in params['wawancara']:
                            wawancara = self.env['sis.asesmen.interview_question'].search([('asesmen', '=', id), ('id', '=', pw['id'])])
                            for w in wawancara:
                                if 'isCompetent' in pw:
                                    if pw['isCompetent']:
                                        is_competent = 1
                                    else:
                                        is_competent = 2
                                    w.write({'is_competent': is_competent})
                                #w.write({'is_competent': pw['isCompetent']})
                                w.write({'answer': pw['answer']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data wawancara, gagal.')
