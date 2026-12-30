# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
from pprint import pprint

ASESMEN_PRINCIPLES_ASPECT_LIST = [
     'Rencana Asesmen',
     'Persiapan Asesmen',
     'Implementasi Asesmen',
     'Keputusan Asesmen',
     'Umpan balik Asesmen',
]
ASESMEN_DIMENSION_LIST = [
     'Bukti dari berbagai asesmen diperiksa untuk konsistensi dimensi kompetensi',
]

# Form 9
ASESMEN_VALIDATION_PROCESS = {
    "validationPurpose": ['Bagian dari proses penjaminan mutu organisasi', 'Mengantisipasi risiko','Memenuhi persyaratan BNSP','Memastikan kesesuaian bukti-bukti','Meningkatkan kualitas asesmen','Mengevaluasi kualitas perangkat asesmen'],
    "validationContext": ['Internal organisasi','Eksternal organisasi', 'Proses lisensi/re lisensi','Dengan kolega asesor','Kolega dari organisasi pelatihan atau asesmen'],
    "validationApproach": ['Panel asesmen', 'Pertemuan moderasi' ,'Mengkaji perangkat asesmen' ,'Acuan pembanding' ,'Pengujian lapangan dan uji coba perangkat asesmen' ,'Umpan balik dari klien']
}

RELEVAN_PERSON = {
    'Asesor kompetensi (wajib)',
    'Lead Asesor',
    'Manager, supervisor',
    'Manager, supervisor',
    'Koord. Pelatihan',
    'Anggota asosiasi industry/profesi'
}

COMPARATIVE_REF = {
    'Standar kompetensi',
    'SOP/IK',
    'Manual Instruction/book',
    'Standar Kinerja',
}

RELATED_DOC = {
    'Skema sertifikasi',
    'SKKNI/SK3/SKI',
    'Perangkat asesmen',
    'Peraturan/Pedoman',
}

VALIDATION_ASPEC = {
    'Proses asesmen',
    'Rencana asesmen',
    'Interpretasi standar kompetensi',
    'Interpretasi acuan pembanding lainnya',
    'Penyeleksian dan penerapan metode asesmen',
    'Penyeleksian dan penerapan perangkat asesmen',
    'Bukti-bukti yang dikumpulkan',
    'Proses pengambilan keputusan',
}

class Asesmen0Api(models.Model):
    _name = 'sis.asesmen0.api'
    _description = 'SIS Asesmen0 API'

    ### FORM 1 - TUJUAN ASESMEN
    @api.model
    def get_tujuan_asesmen(self, user_type, user_id, id=None):
        try:
            data_asesmen = {}
            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    invalid =  self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
                    if invalid:
                        return invalid

                    data_asesmen = {
                        'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                        'bidangUjiId': a.bidang_uji.id or '',
                        'skemaSertifikasiId': a.skema_sertifikasi.id or '',
                        'tujuanAssessmentId': a.tujuan_asesmen2.id or '',
                        'paymentType': a.tipe_pembayaran or '',
                        'sector': a.sector or ''
                    }
            else:
                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'bidangUjiId': False,
                    'skemaSertifikasiId': False,
                    'tujuanAssessmentId': False,
                    'paymentType': '',
                    'sector': ''
                }

            if data_asesmen:
                return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
            else:
                return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self.env['sis.asesmen.api']._general_return(500, str(err))

    @api.model
    def post_tujuan_asesmen(self, user_type, user_id, params=None):
        #try:
        asesmen_id = ''
        current_asesi_step, current_asesor_step = 0, 0
        if 'assessmentId' in params:
            asesmen = self.env['sis.asesmen'].search([('id', '=', params['assessmentId'])])
            if asesmen:
                invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, params['assessmentId'])
                if invalid:
                    return invalid

                for a in asesmen:
                    if 'bidangUjiId' in params:
                        a.write({'bidang_uji': params['bidangUjiId']})
                    if 'skemaSertifikasiId' in params:
                        # jika terjadi perubahan skema sertifikasi, reset dokumen persyaratan
                        if a.skema_sertifikasi.id != params['skemaSertifikasiId']:
                            self.env['sis.asesmen.document'].search([('asesmen', '=', params['assessmentId'])]).unlink()
                        a.write({'skema_sertifikasi': params['skemaSertifikasiId']})
                    if 'tujuanAssessmentId' in params:
                        a.write({'tujuan_asesmen2': params['tujuanAssessmentId']})
                    if 'paymentType' in params:
                        a.write({'tipe_pembayaran': params['paymentType']})
                    if 'sector' in params:
                        a.write({'sector': params['sector']})
                    if 'currentAsesiStep' in params:
                        a.write({'current_asesi_step': params['currentAsesiStep']})
                    if 'currentAsesorStep' in params:
                        a.write({'current_asesor_step': params['currentAsesorStep']})
                    asesmen_id = params['assessmentId']
        else:
            if 'currentAsesiStep' in params:
                current_asesi_step = params['currentAsesiStep']
            if 'currentAsesorStep' in params:
                current_asesor_step = params['currentAsesorStep']
            new_asesmen = self.env['sis.asesmen'].create(
                {
                    'peserta': user_id,
                    'bidang_uji': params['bidangUjiId'] or False,
                    'skema_sertifikasi': params['skemaSertifikasiId'] or False,
                    'tujuan_asesmen2': params['tujuanAssessmentId'] or '',
                    'tipe_pembayaran': params['paymentType'] or '',
                    'sector': params['sector'] or '',
                    'current_asesi_step': current_asesi_step,
                    'current_asesor_step': current_asesor_step,
                    'asesmen_principles': self.build_asesmen_principles(),
                    'competency_dimensions': self.build_asesmen_competency_dimensions(),
                    'prepare_validation_process': self.build_asesmen_validations_proccess(),
                    'asesi_reports': self.build_asesmen_asesi_reports( user_id, params['skemaSertifikasiId'] ),
                    'relevan_person': self.build_asesmen_relevan_person(),
                    'comparative_reference' : self.build_asesmen_comparative_reference(),
                    'related_documents' : self.build_asesmen_related_doc(),
                    'validation_aspects' : self.build_asesmen_validation_aspect(),
                    'validation_finding_and_recommendations' : self.build_asesmen_finding(),
                    'assessment_improvements' : self.build_asesmen_improvement()
                }
            )

            asesmen_id = new_asesmen.id

        if asesmen_id:
            return self.env['sis.asesmen.api']._general_return(200, 'success', asesmen_id)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        #except Exception as err:
        #    return self._general_return(500, str(err))

        # FORM 7 INIT
    def build_asesmen_asesi_reports(self, peserta, skema_id):
        ret = []

        data_unit_competency = []
        sql = '''SELECT * FROM sis_md_unit_kompetensi WHERE active = %s AND id_schema = %s'''
        self._cr.execute(sql, (True, skema_id))
        for data in self._cr.dictfetchall():
            data_temp = {
                'id': data.get('id') or '',
                'code': data.get('code') or '',
                'name': data.get('title') or '',
            }
            data_unit_competency.append(data_temp)

        unit_line = []
        for line in data_unit_competency:
            to_line = {
                'competency_id': line['id'],
                'is_checked': False,
            }
            unit_line.append((0, 0, to_line))

        report_line = {
            'peserta': peserta,
            'is_competent': False,
            'unit_ids': unit_line
        }

        ret.append((0, 0, report_line))
        pprint("report line")
        pprint(ret)
        return ret

    # FORM 8 INIT
    @staticmethod
    def build_asesmen_principles():
        ret = []

        for line in ASESMEN_PRINCIPLES_ASPECT_LIST:
            to_line = {'aspect': line,
                       'is_valid': 0,
                       'is_reliable': 0,
                       'is_flexible': 0,
                       'is_fair': 0,
                       }

            ret.append((0, 0, to_line))

        return ret

    @staticmethod
    def build_asesmen_competency_dimensions():
        ret = []

        for line in ASESMEN_DIMENSION_LIST:
            to_line = {'dimension': line,
                       'is_task_skills': 0,
                       'is_task_management_skills': 0,
                       'is_contingency_management_skills': 0,
                       'is_environment_skills': 0,
                       }

            ret.append((0, 0, to_line))
        return ret\

    # form 9 init
    @staticmethod
    def build_asesmen_validations_proccess():
        ret = []

        for key, line in ASESMEN_VALIDATION_PROCESS.items():
            for process in line:
                to_line = {'group': key,
                           'name': process,
                           'is_checked': 0,
                           }
                ret.append((0, 0, to_line))
        return ret

    @staticmethod
    def build_asesmen_relevan_person():
        ret = []

        for line in RELEVAN_PERSON:
            to_line = {'name': line,
                       'is_checked': 0,
                       'discussion_result' : ''
                       }
            ret.append((0, 0, to_line))
        return ret
    @staticmethod
    def build_asesmen_comparative_reference():
        ret = []

        for line in COMPARATIVE_REF:
            to_line = {'name': line,
                       'is_checked': 0,
                       }
            ret.append((0, 0, to_line))
        return ret
    @staticmethod
    def build_asesmen_related_doc():
        ret = []

        for  line in RELATED_DOC:
            to_line = {'name': line,
                       'is_checked': 0,
                       }
            ret.append((0, 0, to_line))
        return ret

    @staticmethod
    def build_asesmen_validation_aspect():
        ret = []

        for line in VALIDATION_ASPEC:
            to_line = {'name': line,
                       'is_proof_rules_v_checked': 0,
                       'is_proof_rules_a_checked': 0,
                       'is_proof_rules_t_checked': 0,
                       'is_proof_rules_m_checked': 0,
                       'is_assessment_principle_v_checked': 0,
                       'is_assessment_principle_r_checked': 0,
                       'is_assessment_principle_f1_checked': 0,
                       'is_assessment_principle_f2_checked': 0,
                       }
            ret.append((0, 0, to_line))
        return ret

    @staticmethod
    def build_asesmen_finding():
        ret = []

        ret.append((0, 0, {'finding': ''}))
        ret.append((0, 0, {'finding': ''}))
        ret.append((0, 0, {'finding': ''}))
        ret.append((0, 0, {'finding': ''}))
        return ret
    @staticmethod
    def build_asesmen_improvement():
        ret = []

        ret.append((0, 0, {'fixing_activity': ''}))
        ret.append((0, 0, {'fixing_activity': ''}))
        ret.append((0, 0, {'fixing_activity': ''}))
        ret.append((0, 0, {'fixing_activity': ''}))
        return ret





