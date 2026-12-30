# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen7Api(models.Model):
    _name = 'sis.asesmen7.api'
    _description = 'SIS Asesmen7 API'

    ### FORM 5 - ETEST
    @api.model
    def get_etest_detail(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_etest_result = []
        is_etest_completed, is_skipped = False, False
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '4')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '4')

                if a.evident_write == False:
                    is_skipped = True
                # data etest
                etest = self.env['sis.asesmen.etest'].search([('asesmen', '=', id)])
                if etest:
                    is_etest_completed = True
                    for e in etest:
                        data_temp = {
                            'id': e.id or '',
                            'answer': e.jawaban or '',
                            'isCompetent': e.is_competent or False
                        }
                        data_etest_result.append(data_temp)
                else:
                    hasil_uji = self.env['sis.test.hasil_uji'].search([
                        ('peserta_uji', '=', a.peserta.id), ('kegiatan', '=', a.kegiatan.id), ('skema_sertifikasi', '=', a.skema_sertifikasi.id)
                    ])
                    for hu in hasil_uji:
                        is_etest_completed = True
                        hasil_uji_jawaban = self.env['sis.test.hasil_uji_jawaban'].search([
                            ('hasil_uji', '=', hu.id)
                        ])
                        for huj in hasil_uji_jawaban:
                            jawaban_str = ''
                            if huj.jawaban:
                                if huj.jawaban.answer:
                                    jawaban_str = huj.jawaban.answer[:15] or ''
                                    jawaban_str = str(jawaban_str.encode('utf-8').strip()) + '.....'
                            data_temp = {
                                'id': huj.id or '',
                                'answer': jawaban_str or '',
                                'isCompetent': huj.correct or False
                            }
                            data_etest_result.append(data_temp)

                            # insert into asesmen etest
                            self.env['sis.asesmen.etest'].create({
                                'asesmen': id or '',
                                'jawaban': jawaban_str or '',
                                'is_competent': huj.correct or False
                            })

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'isEtestCompleted': is_etest_completed or False,
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'etestResult': data_etest_result,
                    'isSkipped': is_skipped
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_etest_detail(self, user_type, user_id, params=None):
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
                            a.write({'signature_asesi_4': params['asesiSign']})
                            a.write({'signature_asesi_4_date': today})
                    else: # asesor
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_4': params['asesorSign']})
                            a.write({'signature_asesor_4_date': today})
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data bukti tambahan, gagal.')
