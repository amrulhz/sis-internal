# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen10Api(models.Model):
    _name = 'sis.asesmen10.api'
    _description = 'SIS Asesmen10 API'

    ### FROM 7A - KEPUTUSAN ASESMEN
    @api.model
    def get_keputusan_asesmen(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        uk_checked, observasi_checked, portfolio_checked = False, False, False
        wawancara_checked, lisan_checked, tertulis_checked = False, False, False
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, id)
                data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_data(a.skema_sertifikasi.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '6a')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '6a')

                if a.evident1 == 1:
                    portfolio_checked = True
                elif a.evident1 == 2:
                    observasi_checked = True

                if a.evident_write:
                    tertulis_checked = True
                if a.evident_oral:
                    lisan_checked = True
                if a.evident_interview:
                    wawancara_checked = True

                data_asesmen_method = [
                    {
                        'id': 1,
                        'name': 'Unit Kompetensi',
                        'isChecked': True,
                    },
                    {
                        'id': 2,
                        'name': 'Observasi Demonstrasi',
                        'isChecked': observasi_checked,
                    },
                    {
                        'id': 3,
                        'name': 'Portofolio',
                        'isChecked': portfolio_checked,
                    },
                    {
                        'id': 4,
                        'name': 'Pertanyaan Pihak Ketiga Pertanyaan Wawancara',
                        'isChecked': wawancara_checked,
                    },
                    {
                        'id': 5,
                        'name': 'Pertanyaan Lisan',
                        'isChecked': lisan_checked,
                    },
                    {
                        'id': 6,
                        'name': 'Pertanyaan Tertulis',
                        'isChecked': tertulis_checked,
                    },
                    {
                        'id': 7,
                        'name': 'Proyek Kerja',
                        'isChecked': a.asesmen_method7,
                    },
                    {
                        'id': 8,
                        'name': 'Lainnya',
                        'isChecked': a.asesmen_method8,
                    },
                ]

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'unitCompetencies': data_unit_competency,
                    'assessmentStartDate': a.tanggal_uji or '',
                    'assessmentEndDate': a.tanggal_uji_selesai or '',
                    'assessmentMethods': data_asesmen_method,
                    'recommendation': {
                        'isCompetent': a.is_competent,
                        'nextAction': a.follow_action or '',
                        'asesorComment': a.asesor_comment or '',
                    },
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
    def post_keputusan_asesmen(self, user_type, user_id, params=None):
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
                            a.write({'signature_asesi_6a': params['asesiSign']})
                            a.write({'signature_asesi_6a_date': today})
                    else: # asesor
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_6a': params['asesorSign']})
                            a.write({'signature_asesor_6a_date': today})
                            a.write({'tanggal_uji_selesai': today})
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})

                        if 'assessmenMethods' in params:
                            for am in params['assessmenMethods']:
                                if am['id'] == 1:
                                    a.write({'asesmen_method1': am['isChecked']})
                                elif am['id'] == 2:
                                    a.write({'asesmen_method2': am['isChecked']})
                                elif am['id'] == 3:
                                    a.write({'asesmen_method3': am['isChecked']})
                                elif am['id'] == 4:
                                    a.write({'asesmen_method4': am['isChecked']})
                                elif am['id'] == 5:
                                    a.write({'asesmen_method5': am['isChecked']})
                                elif am['id'] == 6:
                                    a.write({'asesmen_method6': am['isChecked']})
                                elif am['id'] == 7:
                                    a.write({'asesmen_method7': am['isChecked']})
                                elif am['id'] == 8:
                                    a.write({'asesmen_method8': am['isChecked']})

                        if 'recommendation' in params:
                            a.write({'is_competent': params['recommendation']['isCompetent']})
                            a.write({'follow_action': params['recommendation']['nextAction']})
                            a.write({'asesor_comment': params['recommendation']['asesorComment']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data pra asesemen, gagal.')
