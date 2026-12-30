# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen8Api(models.Model):
    _name = 'sis.asesmen8.api'
    _description = 'SIS Asesmen8 API'

    ###FORM 6A - CVP
    @api.model
    def get_cvp_detail(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_cvp = []
        data_cvp_element = []
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '5a')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '5a')
                total_question, total_correct, is_hu_competent = self.env['sis.asesmen.api']._get_etest_total(a.peserta.id, a.kegiatan.id, a.skema_sertifikasi.id)
                # data cvp
                cvp = self.env['sis.asesmen.cvp'].search([('asesmen', '=', id)])
                if cvp:
                    for c in cvp:
                        is_valid, is_original, is_new, is_competent = '', '', '', ''
                        if c.is_valid == 1:
                            is_valid = True
                        elif c.is_valid == 2:
                            is_valid = False

                        if c.is_original == 1:
                            is_original = True
                        elif c.is_original == 2:
                            is_original = False

                        if c.is_new == 1:
                            is_new = True
                        elif c.is_new == 2:
                            is_new = False

                        if c.is_competent == 1:
                            is_competent = True
                        elif c.is_competent == 2:
                            is_competent = False

                        data_temp = {
                            'id': c.id,
                            'name': c.document or '',
                            'isValid': is_valid,
                            'isOriginal': is_original,
                            'isUpdated': is_new,
                            'isAdequated': is_competent,
                            'fileUrl': c.bukti_relevan_link or ''
                        }
                        data_cvp.append(data_temp)
                else:
                    #dokumen = self.env['sis.kontak.dokumen'].search([('partner', '=', a.peserta.id)])
                    #for d in dokumen:
                    dokumen = self.env['sis.asesmen.unit_competency'].search([('asesmen', '=', id)])
                    for d in dokumen:
                        data_temp = {
                            'document': d.bukti_relevan or '',
                            'bukti_relevan_link': d.bukti_relevan_link or '',
                            'asesmen': id
                        }
                        #data_cvp.append(data_temp)
                        self.env['sis.asesmen.cvp'].create(data_temp)

                    # for etest answer result
                    if is_hu_competent:
                        is_hu_competent = 1
                    else:
                        is_hu_competent = 2
                    data_temp = {
                        'document': 'Hasil tes tertulis pilihan ganda',
                        'bukti_relevan_link': '',
                        'asesmen': id,
                        'is_competent': is_hu_competent
                    }
                    # data_cvp.append(data_temp)
                    self.env['sis.asesmen.cvp'].create(data_temp)

                    cvp = self.env['sis.asesmen.cvp'].search([('asesmen', '=', id)])
                    for c in cvp:
                        is_adequated = c.is_competent or ''
                        if c.document == 'Hasil tes tertulis pilihan ganda':
                            if is_hu_competent == 1:
                                is_adequated = True
                            else:
                                is_adequated = False
                        data_temp = {
                            'id': c.id,
                            'name': c.document or '',
                            'isValid': c.is_valid or '',
                            'isOriginal': c.is_original or '',
                            'isUpdated': c.is_new or '',
                            'isAdequated': is_adequated,
                            'fileUrl': c.bukti_relevan_link or ''
                        }
                        data_cvp.append(data_temp)

                # data cvp element
                cvp_element = self.env['sis.asesmen.cvp_element'].search([('asesmen', '=', id)])
                if cvp_element:
                    for ce in cvp_element:
                        data_temp = {
                            'id': ce.element.id,
                            'element': ce.element.name or '',
                            'isChecked': ce.is_competent or False,
                            'kuk': ce.element.criteria or ''
                        }
                        data_cvp_element.append(data_temp)
                else:
                    sql = '''
                        SELECT euk.id, euk.name, euk.criteria FROM sis_md_unit_kompetensi uk
                        LEFT JOIN sis_md_element_uk euk ON uk.id = euk.id_unit_kompetensi 
                        WHERE euk.active = %s AND id_schema = %s
                    '''
                    self._cr.execute(sql, (True, a.skema_sertifikasi.id))
                    for data in self._cr.dictfetchall():
                        data_temp = {
                            'id': data.get('id') or '',
                            'element': data.get('name') or '',
                            'isChecked': '',
                            'kuk': data.get('criteria') or ''
                        }
                        data_cvp_element.append(data_temp)

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'portfolioDoc': data_cvp,
                    'interviewDocuments': data_cvp_element,
                    'additionalEvidence': a.additional_evident_note or '',
                    'totalCorrectAnswer': total_correct or '',
                    'totalQuestion': total_question or '',
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'asesorRecommendation': {
                        'recommendation': a.asesor_recommendation or '',
                        'unit': {
                            'id': 1,
                            'code': 'KEU.MR02.001.01',
                            'name': 'Apakah Anda dapat melakukan identifikasi Risiko Kredit',
                            'element': [
                                {
                                    'id': 1,
                                    'name': 'Element 1'
                                }
                            ],
                            'kuk': []
                        }
                    }
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_cvp_detail(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid
            
            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    # cvp
                    if 'portfolioDoc' in params:
                        for pd in params['portfolioDoc']:
                            doc_id = pd['id']
                            cvp = self.env['sis.asesmen.cvp'].search([('id', '=', doc_id)])
                            if cvp:
                                for c in cvp:
                                    if 'isValid' in pd:
                                        if pd['isValid']:
                                            is_valid = 1
                                        else:
                                            is_valid = 2
                                        c.write({'is_valid': is_valid})
                                    if 'isOriginal' in pd:
                                        if pd['isOriginal']:
                                            is_original = 1
                                        else:
                                            is_original = 2
                                        c.write({'is_original': is_original})
                                    if 'isUpdated' in pd:
                                        if pd['isUpdated']:
                                            is_new = 1
                                        else:
                                            is_new = 2
                                        c.write({'is_new': is_new})
                                    if 'isAdequated' in pd:
                                        if pd['isAdequated']:
                                            is_competent = 1
                                        else:
                                            is_competent = 2
                                        c.write({'is_competent': is_competent})

                    # cvp element
                    # delete all then insert a new set
                    if 'interviewDocuments' in params:
                        self.env['sis.asesmen.cvp_element'].search([('asesmen', '=', id)]).unlink()
                        for ind in params['interviewDocuments']:
                            data_temp = {
                                'element': ind['id'] or '',
                                'asesmen': id or '',
                                'is_competent': ind['isChecked'] or False
                            }
                            self.env['sis.asesmen.cvp_element'].create(data_temp)

                    if user_type == 'asesi':
                        if 'currentAsesiStep' in params:
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                        if 'asesiSign' in params:
                            a.write({'signature_asesi_5a': params['asesiSign']})
                            a.write({'signature_asesi_5a_date': today})
                    else:  # asesor
                        if 'asesorRecommendation' in params:
                            asesor_recommendation = params['asesorRecommendation']['recommendation']
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_5a': params['asesorSign']})
                            a.write({'signature_asesor_5a_date': today})
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                        if 'additionalEvidence' in params:
                            a.write({'additional_evident_note': params['additionalEvidence']})
                        a.write({'asesor_recommendation': asesor_recommendation})
                        if asesor_recommendation == 1:
                            a.write({'is_competent': True})
                        else:
                            a.write({'is_competent': False})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data CVP, gagal.')

