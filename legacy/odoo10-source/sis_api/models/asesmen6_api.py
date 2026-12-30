# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen6Api(models.Model):
    _name = 'sis.asesmen6.api'
    _description = 'SIS Asesmen6 API'

    ### FORM 4B - PRA-ASESMEN
    @api.model
    def get_pra_asesmen(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        data_evident2 = []
        day = ''
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '3b')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '3b')
                if a.tanggal_uji:
                    day = datetime.strptime(a.tanggal_uji, '%Y-%m-%d')
                    day = day.strftime("%A")

                # data evident 2
                if a.evident_write:
                    data_evident2.append(1)
                if a.evident_oral:
                    data_evident2.append(2)
                if a.evident_interview:
                    data_evident2.append(3)

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'evidences': {
                        'method': a.evident1 or '',
                        'testType': data_evident2 or []
                    },
                    'schedule': {
                        'date': a.tanggal_uji or '',
                        'time': a.waktu_uji or '',
                        'day': day,
                        'tuk': {
                            'id': a.tuk.id or False,
                            'name': a.tuk.name or ''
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
    def post_pra_asesmen(self, user_type, user_id, params=None):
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
                            a.write({'signature_asesi_3b': params['asesiSign']})
                            a.write({'signature_asesi_3b_date': today})
                    else: # asesor
                        #evident2 = "".join(params['evidences']['testType'])
                        if 'evidences' in params:
                            print(params['evidences'])
                            a.write({'evident1': params['evidences']['method']})
                            # reset
                            a.write({'evident_write': False})
                            a.write({'evident_oral': False})
                            a.write({'evident_interview': False})

                            for test in params['evidences']['testType']:
                                if test == 1:
                                    a.write({'evident_write': True})
                                if test == 2:
                                    a.write({'evident_oral': True})
                                if test == 3:
                                    a.write({'evident_interview': True})
                        if 'asesorSign' in params:
                            a.write({'signature_asesor_3b': params['asesorSign']})
                            a.write({'signature_asesor_3b_date': today})
                        if 'currentAsesorStep' in params:
                            a.write({'current_asesor_step': params['currentAsesorStep']})
                return self.env['sis.asesmen.api']._general_return(200, 'success', '')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data pra asesemen, gagal.')

    @api.model
    def post_jadwal_ulang(self, user_type, user_id, params=None):
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    if 'date' in params:
                        a.write({'tanggal_uji': params['date']})
                        a.write({'reschedule_date': params['date']})
                    if 'time' in params:
                        a.write({'waktu_uji': params['time']})
                        a.write({'reschedule_time': params['time']})
                    if 'reason' in params:
                        a.write({'reschedule_reason': params['reason']})
                    a.write({'state': 'rescheduled'})

        return self.env['sis.asesmen.api']._general_return(200, 'success', '')
