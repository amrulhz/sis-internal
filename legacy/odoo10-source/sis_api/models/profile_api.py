# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
from pprint import pprint

class ProfileApi(models.Model):
    _name = 'sis.profile.api'
    _description = 'SIS Profile API'

    @api.model
    def get_profile(self, user_type, user_id):
        #try:
        data_profile = {}
        if user_id and user_type:
            profile = self.env['sis.kontak.partner'].search([('id', '=', user_id)])
            for p in profile:
                data_education = self._get_data_education(user_id)
                data_work = self._get_data_work(user_id)
                data_last_work = self._get_data_last_work(user_id)
                data_document = self._get_data_document(user_id)
                is_profile_completed = self._check_profile_completed(p)

                is_password_empty = True
                if p.password:
                    is_password_empty = False

                user_image = ''
                if p.image:
                    user_image = 'data:image/*;base64,' + p.image

                data_profile = {
                    'id': user_id,
                    'userType': user_type or '',
                    'name': p.name or '',
                    'email': p.email or '',
                    'isVerified': True,
                    'isProfileCompleted': is_profile_completed,
                    'isPasswordEmpty': is_password_empty,
                    'dataPersonal': {
                        'nia': p.nia or '',
                        'nik': p.nik or '',
                        'passport': p.passport or '',
                        'birthPlace': p.pob or '',
                        'birthDate': p.dob or '',
                        'gender': p.gender or '',
                        'mobileNumber': p.personal_mobile or '',
                        'phoneNumber': p.personal_phone or '',
                        'address': p.full_street_add or '',
                        'motherName': p.mother_name or '',
                        'idNumber': p.no_id_partner or '',
                        'nationality': p.nationality or '',
                        'joinDate': data_last_work['year_in'] or '',
                        'jobTitle': data_last_work['jabatan'] or '',
                        'jobId': data_last_work['id'] or '',
                        'memberType': {
                            'id': p.tipe_asesi.id or '',
                            'name': p.tipe_asesi.name or ''
                        },
                        'institution': {
                            'id': p.institusi.id or '',
                            'name': p.institusi.name or ''
                        },
                        'workClassification': {
                            'id': p.current_work_classification.id or '',
                            'name': p.current_work_classification.name or ''
                        },
                        'lastEducation': {
                            'id': p.last_education.id or '',
                            'name': p.last_education.name or ''
                        },
                        'country': {
                            'id': p.country.id or '',
                            'name': p.country.name or ''
                        },
                        'province': {
                            'id': p.state.id or '',
                            'name': p.state.name or ''
                        },
                        'city': {
                            'id': p.city.id or '',
                            'name': p.city.name or ''
                        },
                        'district': {
                            'id': '',
                            'name': ''
                        },
                        'subDistrict': {
                            'id': '',
                            'name': ''
                        },
                        'zipCode': p.zip or ''
                    },
                    'dataEducations': data_education,
                    'dataWorkExperiences': data_work,
                    'dataDocuments': data_document,
                    'photoUrl': user_image
                }
        else:
            return self.env['sis.profile.api']._general_return(400, 'RPC:Terdapat kesalahan pada data yang dikirim.')

        if data_profile:
            return self.env['sis.profile.api']._general_return(200, 'success', data_profile)
        else:
            return self.env['sis.profile.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        #except Exception as err:
        #    return self.env['sis.profile.api']._general_return(500, str(err))

    def _get_data_education(self, user_id):
        data_education = []
        education = self.env['sis.kontak.pendidikan'].search([('partner', '=', user_id)])
        for e in education:
            data_temp = {
                'id': e.id,
                'institution': {
                    'id': e.institusi.id or '',
                    'name': e.institusi.name or ''
                },
                'strata': {
                    'id': e.strata_pendidikan.id or '',
                    'name': e.strata_pendidikan.name or ''
                },
                'major': e.kompetensi or '',
                'yearIn': e.year_in or '',
                'yearOut': e.year_out or '',
                'isActive': e.is_current or ''
            }
            data_education.append(data_temp)
        return data_education

    def _get_data_work(self, user_id):
        data_work = []
        work = self.env['sis.kontak.pekerjaan'].search([('partner', '=', user_id)])
        for w in work:
            data_temp = {
                'id': w.id,
                'institution': {
                    'id': w.institusi.id or '',
                    'name': w.institusi.name or ''
                },
                'classification': {
                    'id': w.klasifikasi_pekerjaan.id or '',
                    'name': w.klasifikasi_pekerjaan.name or ''
                },
                #'position': w.posisi.name or '',
                'startDate': w.year_in or '',
                'endDate': w.year_out or '',
                'isIntern': w.is_magang or '',
                'internNumber': w.no_sk_magang or '',
                'isActive': w.is_current or '',
                'title': w.jabatan or '',
                'yearIn': w.year_in or '',
                'yearOut': w.year_out or ''
            }
            data_work.append(data_temp)
        return data_work

    def _get_data_document(self, user_id):
        data_document = []
        document = self.env['sis.kontak.dokumen'].search([('partner', '=', user_id)])
        for d in document:
            data_temp = {
                'id': d.id,
                'name': d.name or '',
                'fileType': '',
                'fileUrl': d.url or ''
            }
            data_document.append(data_temp)
        return data_document

    def _get_data_last_work(self, user_id):
        data_work = {
            'id': '',
            'jabatan': '',
            'year_in': ''
        }
        work = self.env['sis.kontak.pekerjaan'].search([('partner', '=', user_id), ('is_current', '=', True)], limit=1)
        if work:
            for w in work:
                data_work['id'] = w.id or ''
                data_work['jabatan'] = w.jabatan or ''
                data_work['year_in'] = w.year_in or ''
        else:
            work = self.env['sis.kontak.pekerjaan'].search([('partner', '=', user_id)], order="id desc", limit=1)
            for w in work:
                data_work['id'] = w.id or ''
                data_work['jabatan'] = w.jabatan or ''
                data_work['year_in'] = w.year_in or ''
        return data_work

    def _check_profile_completed(self, data=[]):
        is_profile_completed = False
        if data.email and data.nik and data.gender and data.mother_name and data.current_work_classification \
            and data.street and data.country and data.state and data.city and data.zip and data.dob and data.pob \
            and data.nationality and data.personal_phone and data.institusi and data.no_id_partner and data.last_education:
            is_profile_completed = True
        return is_profile_completed
    def _general_return(self, code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }





