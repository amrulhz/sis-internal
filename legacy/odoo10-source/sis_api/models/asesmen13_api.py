# -*- coding: utf-8 -*-
import json

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
from pprint import  pprint
import re
class Asesmen13Api(models.Model):
    _name = 'sis.asesmen13.api'
    _description = 'SIS Asesmen13 API'

    @api.model
    def get_laporan(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_unit_competency = []
        schedule = {}
        results = []
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                # data certificate
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2 , a.id)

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
                #     'day': (self.env['sis.asesmen.api'].get_string_day(datetime.strptime(a.tanggal_uji,'%Y-%m-%d')) if a.tanggal_uji else '-')  ,
                #     'tuk': {
                #         'id': a.tuk.id or False,
                #         'name': a.tuk.name or ''
                #     }
                # }
                # data_certificate.update(schedule)

                if a.asesi_reports:
                    for item in a.asesi_reports:
                        unit_ids = []
                        if item.unit_ids:
                            for unit in item.unit_ids:
                                unit_id = {
                                    "id": unit.id,
                                    'competencyId' : unit.competency_id.id,
                                    "code":unit.competency_id.code,
                                    "name": unit.competency_id.title,
                                    "isChecked" : unit.is_checked
                                }
                                unit_ids.append(unit_id)

                        result_item = {
                            'resultId': item.id,
                            'pesertaId': item.peserta.id,
                            'asesiName': item.peserta.name,
                            "unitIds" : unit_ids,
                            'isCompetent': a.is_competent,
                        }
                        results.append(result_item)
                data_asesmen = {
                    "formUrl": "http://www.orimi.com/pdf-test.pdf",
                    'certificationData': data_certificate,
                    'tuk': {
                        'id': a.tuk.id or False,
                        'name': a.tuk.name or ''
                    },
                    'unitCompetencies': data_unit_competency,
                    'results': results,
                    'asesiInfo': {
                        'signatureDate': today,
                        'name': a.peserta.name or '',
                        'signature': a.peserta.path_signature_upload or '',
                    },
                    'assessmentAspect': a.asesmen_aspect or '',
                    'rejectionNotes': a.rejection_note or '',
                    'improvementAdvise': a.improvement_advise or '',
                    'asesorNotes': a.asesor_note or '',
                    'asesorInfo': {
                        'signDate': a.signature_asesor_7_date,
                        'noReg': a.asesor_1.no_met or '',
                        'name': a.asesor_1.name or '',
                        'signUrl': a.signature_asesor_7 or '',
                    },
                    'currentAsesiStep': a.current_asesi_step or 0
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_laporan(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            object_id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, object_id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', object_id)])
            if asesmen:
                for a in asesmen:
                    # if user_type == 'asesor':  #only asesor
                    to_update = {
                        # 'current_asesor_step': params['currentAsesorStep'],
                        # 'asesmen_aspect': params['assessmentAspect'],
                        # 'rejection_note': params['rejectionNotes'],
                        # 'improvement_advise': params['improvementAdvise'],
                        # 'asesor_note': params['asesorNotes']
                    }

                    if 'assessmentAspect' in params:
                        to_update['asesmen_aspect'] = params['assessmentAspect']
                    if 'rejectionNotes' in params:
                        to_update['rejection_note'] = params['rejectionNotes']
                    if 'improvementAdvise' in params:
                        to_update['improvement_advise'] = params['improvementAdvise']
                    if 'asesorNotes' in params:
                        to_update['asesor_note'] = params['asesorNotes']
                    if 'currentAsesorStep' in params:
                        to_update['current_asesor_step'] = params['currentAsesorStep']
                    if 'asesorSign' in params:
                        to_update['signature_asesor_7'] = params['asesorSign']
                        to_update['signature_asesor_7_date'] = today

                    asesi_reports = params['results']
                    pprint("asesi report")
                    pprint(asesi_reports)
                    if asesi_reports:
                        for item in asesi_reports:
                            if item['unitIds']:
                                unit_ids = item['unitIds']
                                item['unitIds'] = self.build_asesmen_detail_list(unit_ids)

                        # for item in asesi_reports:
                        #     if item.unit_ids:
                        #         unit_ids = []
                        #         for unit in item.unit_ids:
                        #             unit_id = {
                        #                 'competency_id' : unit
                        #             }


                    to_update['asesi_reports'] = self.build_asesmen_detail_list(
                        asesi_reports, 'result_id')

                    pprint("asesi reposrt after")
                    pprint(asesi_reports)

                    a.write(to_update)

                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data laporan asesemen, gagal.')

    @staticmethod
    def camel_to_snake(name):
        name = re.sub('(.)([A-Z][a-z]+)', r'\1_\2', name)
        return re.sub('([a-z0-9])([A-Z])', r'\1_\2', name).lower()

    @staticmethod
    def build_asesmen_detail_list(params , table_id= 'id' ):
        ret = []
        for item in params:
            for key,val in item.items():
                new_key = Asesmen13Api.camel_to_snake(key)
                item[new_key] = item.pop(key)

            # if item.has_key(table_id):
            ret.append((1, item[table_id], item))
            # else:
            #     ret.append((0, 0, item))

        return ret
