# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen5Api(models.Model):
    _name = 'sis.asesmen5.api'
    _description = 'SIS Asesmen5 API'

    ### FROM 4A - KEGIATAN ASESMEN
    @api.model
    def get_kegiatan_asessmen(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '3A')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '3A')
                data_kegiatan = self._get_kegiatan_data(id)
                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'assessmentActivity': data_kegiatan,
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'reviewer': data_asesor
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_kegiatan_asessmen(self, user_type, user_id, params=None):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    # update kegiatan
                    if 'assessmentActivity' in params:
                        activity = self.env['sis.asesmen.activity'].search([('asesmen', '=', id)]).unlink()
                        for q in params['assessmentActivity']:
                            data_temp = {
                                'name': q['name'] or '',
                                'is_checked': q['isChecked'] or False,
                                'notes': q['notes'] or False,
                                'asesmen': id or ''
                            }
                            self.env['sis.asesmen.activity'].create(data_temp)

                    if 'reviewer' in params:
                        a.write({'asesor_note_4a': params['reviewer']['comment']})

                    if user_type == 'asesi':
                        if 'currentAsesiStep' in params:
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                        if 'asesiSign' in params:
                            a.write({'signature_asesi_3a': params['asesiSign']})
                            a.write({'signature_asesi_3a_date': today})
                    else: # asesor
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_3a': params['asesorSign']})
                            a.write({'signature_asesor_3a_date': today})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data banding, gagal.')

    def _get_kegiatan_data(self, asesmen_id=None):
        data_banding = []
        bandings = self.env['sis.asesmen.activity'].search([('asesmen', '=', asesmen_id)])
        if bandings:
            for b in bandings:
                data_temp = {
                    'id': b.id,
                    'name': b.name or '',
                    'isChecked': b.is_checked or False,
                    'notes': b.notes or ''
                }
                data_banding.append(data_temp)
        else:
            data_banding = [
                {
                    'name': 'Instruksi perangkat asesmen dan kondisi asesmen diidentifikasi dengan jelas',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Informasi tertulis dituliskan secara tepat',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Kegiatan asesmen membahas persyaratan bukti untuk kompetensi atau kompetensi yang diases',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Tingkat kesulitan bahasa, literasi, dan berhitung sesuai dengan tingkat unit kompetensi yang dinilai.',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Tingkat kesulitan kegiatan sesuai dengan kompetensi atau kompetensi yang diases',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Contoh, benchmark dan / atau ceklis asesmen tersedia untuk digunakan dalam pengambilan keputusan asesmen.',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Diperlukan modifikasi (seperti yang diidentifikasi dalam Komentar) ',
                    'isChecked': '',
                    'notes': ''
                },
                {
                    'name': 'Tugas asesmen siap digunakan',
                    'isChecked': '',
                    'notes': ''
                }
            ]

        return data_banding