# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
import re
from pprint import pprint


class Asesmen14Api(models.Model):
    _name = 'sis.asesmen14.api'
    _description = 'SIS Asesmen14 API'

    @api.model
    def get_meninjau(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_unit_competency = []
        schedule = {}
        assessment_matches = {}
        aspect_reviewed = []
        competencies_fulfilled = {}
        competencies_aspect_reviewed = []
        reviewer = {}
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                # data certificate
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)

                # data unit kompetensi
                sql = '''SELECT * FROM sis_md_unit_kompetensi WHERE active = %s AND id_schema = %s'''
                self._cr.execute(sql, (True, a.skema_sertifikasi.id))
                for data in self._cr.dictfetchall():
                    unit_competency_id = data.get('id')
                    data_temp = {
                        'id': data.get('id') or '',
                        'code': data.get('code') or '',
                        'name': data.get('title') or '',
                    }
                    data_unit_competency.append(data_temp)
                # schedule = {
                #     'date': a.tanggal_uji or '',
                #     'time': a.waktu_uji or '',
                #     'day': (self.env['sis.asesmen.api'].get_string_day(datetime.strptime(a.tanggal_uji,'%Y-%m-%d')) if a.tanggal_uji else '-') ,
                #     'tuk': {
                #         'id': a.tuk.id or False,
                #         'name': a.tuk.name or ''
                #     }
                # }
                # data_certificate.update(schedule)

                if a.asesmen_principles:
                    for item in a.asesmen_principles:
                        asesmen_principles_item = {
                            'aspectId': item.id,
                            'aspectName': item.aspect,
                            'isValid': item.is_valid or '',
                            'isReliable': item.is_reliable or '',
                            'isFlexible': item.is_flexible or '',
                            'isFair': item.is_fair or '',
                        }
                        aspect_reviewed.append(asesmen_principles_item)
                assessment_matches = {
                    'aspectsReviewed': aspect_reviewed,
                    'improvementRecommendation': a.asesmen_principle_note or ''
                }

                if a.competency_dimensions:
                    for item in a.competency_dimensions:
                        competency_dimensions_item = {
                            'aspectId': item.id,
                            'aspectName': item.dimension,
                            'isTaskSkills': item.is_task_skills or '',
                            'isTaskManagementSkills': item.is_task_management_skills or '',
                            'isContingencyManagementSkills': item.is_contingency_management_skills or '',
                            'isEnvironmentSkills': item.is_environment_skills or '',
                            'isTransferSkills': item.is_transfer_skills or '',
                        }
                        competencies_aspect_reviewed.append(competency_dimensions_item)
                competencies_fulfilled = {
                    'aspectsReviewed': competencies_aspect_reviewed,
                    'improvementRecommendation': a.competency_dimension_note or ''
                }
                data_asesmen = {
                    "formUrl": "http://www.orimi.com/pdf-test.pdf",
                    'certificationData': data_certificate,
                    'tuk': {
                        'id': a.tuk.id or False,
                        'name': a.tuk.name or ''
                    },
                    'unitCompetencies': data_unit_competency,
                    'assessmentMatches': assessment_matches,
                    'competenciesFulfilled': competencies_fulfilled,
                    'asesiInfo': {
                        'signatureDate': today,
                        'name': a.peserta.name or '',
                        'signature': a.peserta.path_signature_upload or '',
                    },
                    'reviewer': {
                        'signDate': today,
                        'name': a.asesor_1.name or '',
                        'signUrl': a.asesor_1.path_signature_upload or '',
                        'comment': a.reviewer_note or ''
                    },

                    'asesorInfo': {
                        'signDate': a.signature_asesor_9_date,
                        'noReg': a.asesor_1.no_met or '',
                        'name': a.asesor_1.name or '',
                        'signUrl': a.signature_asesor_9 or ''
                    },
                    'currentAsesorStep': a.current_asesor_step or 0
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_meninjau(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            object_id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, object_id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', object_id)])
            if asesmen:
                for a in asesmen:
                    # a.write({'signature_asesor': params['signature']})
                    to_update = {'asesmen_principle_note': params['assessmentMatches']['improvementRecommendation'],
                                 'competency_dimension_note': params['competenciesFulfilled'][
                                     'improvementRecommendation'],
                                 'reviewer_note': params['reviewer']['comment'],
                                 'asesmen_principles': self.build_asesmen_principles_dimension(
                                     params['assessmentMatches']['aspectsReviewed']),
                                 'competency_dimensions': self.build_asesmen_principles_dimension(
                                     params['competenciesFulfilled']['aspectsReviewed'])
                                 }

                    if 'currentAsesorStep' in params:
                        to_update['current_asesor_step'] = params['currentAsesorStep']
                    if 'asesorSign' in params:
                        to_update['signature_asesor_9'] = params['asesorSign']
                        to_update['signature_asesor_9_date'] = today

                    if 'action' in params:
                        if params['action'] == 'submit':
                            to_update['state'] = 'completed'

                    a.write(to_update)

                return self.env['sis.asesmen.api']._general_return(200, 'success')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Pembuatan data proses asesemen, gagal.')

    @staticmethod
    def camel_to_snake(name):
        name = re.sub('(.)([A-Z][a-z]+)', r'\1_\2', name)
        return re.sub('([a-z0-9])([A-Z])', r'\1_\2', name).lower()

    @staticmethod
    def build_asesmen_principles_dimension(params):
        ret = []
        for item in params:
            for key, val in item.items():
                new_key = Asesmen14Api.camel_to_snake(key)
                item[new_key] = item.pop(key)

            ret.append((1, item['aspect_id'], item))

        return ret
