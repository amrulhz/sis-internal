# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen1Api(models.Model):
    _name = 'sis.asesmen1.api'
    _description = 'SIS Asesmen1 API'

    ### FORM 2A - PERMOHONAN ASESMEN
    @api.model
    def get_permohonan_asesmen(self, user_type, user_id, id=None):
        # try:
        data_asesmen = {}
        data_document = []
        admin_recommendation = ''

        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id, a.skema_sertifikasi.standard_type)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '2a')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '2a')

                # data document
                documents = self.env['sis.asesmen.document'].search([('asesmen', '=', id)])
                if documents:
                    for d in documents:
                        if d.is_mandatory == 'mandatory':
                            is_mandatory = True
                        else:
                            is_mandatory = False

                        if d.is_exist == 1:
                            is_exist = True
                            if d.is_competent == 1:
                                is_competent = True
                            else:
                                is_competent = False
                        else:
                            is_exist = False
                            is_competent = ''

                        data_temp = {
                            'documentId': d.id or '',
                            'documentName': d.name or '',
                            'documentUrl': d.document_file or '',
                            'isExist': is_exist or '',
                            'isCompetent': is_competent,
                            'isMandatory': is_mandatory or False
                        }
                        data_document.append(data_temp)
                else:
                    # kalau belum ada record dokumen, maka create dan get dari record yang baru terbentuk
                    documents = self.env['sis.md.syarat_sertifikasi'].search([
                        ('id_schema', '=', a.skema_sertifikasi.id), ('tipe_kegiatan', '=', 'register'),
                        ('tipe_syarat_sertifikasi.code', '=', 'DOK')
                    ])
                    for d in documents:
                        data_temp = {
                            'asesmen': id,
                            'document': d.id or '',
                            'documentName': d.name or ''
                        }
                        self.env['sis.asesmen.document'].create(data_temp)

                    documents = self.env['sis.asesmen.document'].search([('asesmen', '=', id)])
                    for d in documents:
                        if d.is_mandatory == 'mandatory':
                            is_mandatory = True
                        else:
                            is_mandatory = False

                        if d.is_exist == 1:
                            is_exist = True
                        else:
                            is_exist = False

                        if d.is_competent == 1:
                            is_competent = True
                        else:
                            is_competent = False

                        data_temp = {
                            'documentId': d.id or '',
                            'documentName': d.name or '',
                            'documentUrl': d.document_file or '',
                            'isExist': is_exist or '',
                            'isCompetent': is_competent or '',
                            'isMandatory': is_mandatory or False
                        }
                        data_document.append(data_temp)

                if a.signature_admin:
                    signature_admin = 'data:image/*;base64,' + str(a.signature_admin)
                else:
                    signature_admin = ''

                if a.admin_recommendation:
                    if a.admin_recommendation == 1:
                        admin_recommendation = 'Diterima'
                    else:
                        admin_recommendation = 'Tidak Diterima'

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'asesiId': a.peserta.id or '',
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'documentCompetencies': data_document,
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'adminLspInfo': {
                        'name': a.nama_admin_lsp,
                        'signDate': a.admin_sign_date,
                        'signUrl': signature_admin,
                        'regNumber': a.admin_lsp.no_reg or '',
                        'recommendation': admin_recommendation,
                        'notes': a.admin_notes or ''
                    }
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_permohonan_asesmen(self, user_type, user_id, params=None):
        data_document = []
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")

        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            if 'documentCompetencies' in params:
                for dc in params['documentCompetencies']:
                    data_document = self.env['sis.asesmen.document'].search([('id', '=', dc['id'])])
                    for d in data_document:
                        if 'isExist' in dc:
                            if dc['isExist']:
                                is_exist = 1
                            else:
                                is_exist = 2
                            d.write({'is_exist': is_exist})
                        if 'isCompetent' in dc:
                            if dc['isCompetent']:
                                is_competent = 1
                            else:
                                is_competent = 2
                            d.write({'is_competent': is_competent})
                        if 'file' in dc:
                            d.write({'document_file': dc['file']})

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    if 'currentAsesiStep' in params:
                        a.write({'current_asesi_step': params['currentAsesiStep']})
                    if 'asesiSign' in params:
                        if params['asesiSign']:
                            a.write({'signature_asesi_2a': params['asesiSign']})
                            a.write({'signature_asesi_2a_date': today})
                    if 'currentAsesorStep' in params:
                        a.write({'current_asesor_step': params['currentAsesorStep']})

        #if data_document:
        return self.env['sis.asesmen.api']._general_return(200, 'success', '')
        #else:
        #    return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data permohonan asesmen, gagal.')

