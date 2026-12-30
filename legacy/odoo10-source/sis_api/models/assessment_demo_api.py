# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
import json

class DemoAssessmentApi(models.Model):
    _name = 'sis.demo.assessment.api'
    _description = 'SIS Demo Assessment API'

    def _get_demo_ids(self):
        json_raw = self.sudo().env['ir.config_parameter'].get_param('demo_ids')
        json_var = json.loads(json_raw)
        return json_var

    @api.model
    def get_interview_list(self, user_type, user_id):
        try:
            data_interview = []
            filters_data = {}

            if user_type and user_id:
                invalid_user_type = self._is_asesor_or_asesi(user_type)
                if invalid_user_type:
                    return invalid_user_type

                demo_ids = self._get_demo_ids()
                kegiatan_peserta_id = demo_ids['kegiatan_peserta']
                pagination_data = {
                    'page': 1,
                    'perPage': 1,
                    'totalPage': 1,
                    'totalData': 1
                }

                # GET THE DATA
                sql = '''SELECT skp.id as peserta_kegiatan_id, skp.kegiatan, skp.peserta, sa.id as assess_id, 
                    sa.tuk_asesi, sa.tuk_asesor_1, sa.tuk_asesor_2, sa.state as assess_status, 
                    skp.nama_peserta, sa.is_asesor_data_completed
                    FROM sis_kegiatan_peserta skp
                    LEFT JOIN sis_kegiatan sk ON sk.id = skp.kegiatan
                    LEFT JOIN sis_kegiatan_sesi sks ON sks.id = skp.sesi
                    LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = skp.skema
                    LEFT JOIN sis_md_tuk smt ON smt.id = sk.tuk
                    LEFT JOIN sis_assessment sa ON sa.kegiatan = skp.kegiatan AND sa.peserta = skp.peserta
                    WHERE skp.id = ''' + str(kegiatan_peserta_id)
                self._cr.execute(sql)
                for data in self._cr.dictfetchall():
                    interview_id = data.get('assess_id') or ''
                    interview_state = data.get('assess_status') or 'new'
                    tuk_asesi = data.get('tuk_asesi') or ''
                    tuk_asesor_1 = data.get('tuk_asesor_1') or ''
                    tuk_asesor_2 = data.get('tuk_asesor_2') or ''
                    is_asesor_data_completed = data.get('is_asesor_data_completed') or False

                    pesertas = self.env['sis.kegiatan.peserta'].search([('id', '=', data.get('peserta_kegiatan_id'))])
                    for p in pesertas:
                        meet_url = p.meet_url or ''
                        meet_description = p.meet_description or ''

                        role = 'asesi'
                        place_detail = tuk_asesi or ''
                        if user_type == 'asesor':
                            if user_id == p.asesor_1.id:
                                role = 'asesor1'
                                place_detail = tuk_asesor_1 or ''
                            elif user_id == p.asesor_2.id:
                                role = 'asesor2'
                                place_detail = tuk_asesor_2 or ''

                        data_interview_temp = {
                            'id': p.peserta.id or '',
                            'name': p.peserta.name or '',
                            'nia': p.peserta.nia or '',
                            'nik': p.peserta.nik or '',
                            'date': p.tanggal_uji or '',
                            'status': interview_state or 'new',
                            'asesor1': {
                                'id': p.asesor_1.id or '',
                                'name': p.asesor_1.name or ''
                            },
                            'asesor2': {
                                'id': p.asesor_2.id or '',
                                'name': p.asesor_2.name or ''
                            },
                            'asesi': {
                                'id': p.peserta.id or '',
                                'name': p.peserta.name or ''
                            },
                            'activity': {
                                'id': p.kegiatan.id or '',
                                'name': p.kegiatan.name or ''
                            },
                            'session': {
                                'id': p.sesi.id or '',
                                'name': p.sesi.name or '',
                                'start_time': p.sesi.waktu_uji_mulai or '',
                                'end_time': p.sesi.waktu_uji_akhir or '',
                                'time_zone': p.kegiatan.tuk.zona_waktu or ''
                            },
                            'institution': {
                                'id': p.peserta.institusi.id or '',
                                'name': p.peserta.institusi.name or ''
                            },
                            'level': {
                                #'id': 1 or '',  # no id available. we get the label only instead
                                'id': p.skema.id,
                                'name': p.bidang_uji_level or ''
                            },
                            'language': {
                                'id': 1 or '',
                                'name': 'indonesia' or ''  # temporary hardcode
                            },
                            'place': {
                                'id': p.kegiatan.tuk.id or '',
                                'name': p.kegiatan.tuk.name or ''
                            },
                            'interview': {
                                'id': interview_id or '',
                                'status': interview_state or ''
                            },
                            'isButtonEnabled': True,
                            'role': role or '',
                            'placeDetail': place_detail or '',
                            'isFastTrack': p.is_fast_track,
                            'meetUrl': meet_url,
                            'meetDesc': meet_description
                        }
                        data_interview.append(data_interview_temp)

                meta = {
                    'pagination': pagination_data,
                    'filters_data': filters_data
                }
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_interview:
                return self._general_return(200, 'success', data_interview, meta)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
           return self._general_return(500, str(err))

    @api.model
    def get_interview_detail(self, user_type, user_id):
        try:
            data_interview = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                for a in assessment:
                    data_interview = self._get_inteview_detail(user_type, user_id, a, True)
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_interview:
                return self._general_return(200, 'success', data_interview)
            else:
                return self._general_return(400, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def add_interview(self, user_type, user_id):
        try:
            data_interview = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                for a in assessment:
                    data_interview = self._get_inteview_detail(user_type, user_id, a)

            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_interview:
                return self._general_return(200, 'success', data_interview)
            else:
                return self._general_return(500, 'RPC:Proses pembuatan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def update_interview_detail(self, user_type, user_id):
        try:
            data_interview = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                for a in assessment:
                    data_interview = self._get_inteview_detail(user_type, user_id, a)
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_interview:
                return self._general_return(200, 'success', data_interview)
            else:
                return self._general_return(500, 'RPC:Proses perubahan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_interview_document(self, user_type, user_id):
        try:
            data_document = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                interview_id = demo_ids['assessment']
                asesi_id = demo_ids['asesi']
                assessment = self.env['sis.assessment'].search([('id', '=', interview_id)])
                if assessment:
                    interview_documents = self.env['sis.assessment.document'].search([('assessment', '=', interview_id)])
                    if interview_documents:
                        for i in interview_documents:
                            data_temp = {
                                'document': i.document.id or '',
                                'name': i.name or '',
                                'url': i.document.url,
                                'is_checked': True,
                            }
                            data_document.append(data_temp)
                    else:
                        documents = self.env['sis.kontak.dokumen'].search([('partner', '=', asesi_id)])
                        for d in documents:
                            data_temp = {
                                'document': d.id or '',
                                'name': d.name or '',
                                'url': d.url,
                                'is_checked': False,
                            }
                            data_document.append(data_temp)

                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_document:
                return data_document
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))
        
    @api.model
    def get_interview_portfolio(self, user_type, user_id):
        try:
            data_portfolio_category = []
            skema_sertifikasi_id = ''

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                    if assessment:
                        for a in assessment:
                            skema_sertifikasi_id = a.skema_sertifikasi.id
                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')

                    categories = self.env['sis.md.portfolio.category'].search([('active', '=', True)])
                    for c in categories:
                        portfolios = []
                        interview_portfolios = self.env['sis.assessment.portfolio'].search([('assessment', '=', assessment_id), ('portfolio_category', '=', c.id)])

                        if interview_portfolios:
                            for ip in interview_portfolios:
                                portfolios_temp = {
                                    'id': ip.id,
                                    'name': ip.portfolio_question.name or '',
                                    'is_checked': ip.is_checked or False,
                                    'is_competent': ip.is_competent or False,
                                    'is_show_option': False,
                                    'active': ip.portfolio_question.active or False
                                }
                                portfolios.append(portfolios_temp)
                        else:
                            get_portfolio = '''select id, COALESCE(name,'') as name, is_show_option, false as is_checked, false as is_competent, active from sis_md_skema_sertifikasi_portfolio where active=True and id_portfolio_category=%s and id_schema=%s'''
                            self._cr.execute(get_portfolio, (c.id, skema_sertifikasi_id))
                            portfolios = self.env.cr.dictfetchall()

                        if portfolios:
                            data_portfolio_category_temp = {
                                'id': c.id,
                                'title': c.name,
                                'active': c.active,
                                'lists': portfolios
                            }
                            data_portfolio_category.append(data_portfolio_category_temp)
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat melihat pertanyaan Portfolio')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_portfolio_category:
                return self._general_return(200, 'success', data_portfolio_category)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))
        
    @api.model
    def get_interview_question(self, user_type, user_id):
        try:
            data_pertanyaan = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                asesor_id = demo_ids['asesor']

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                    if assessment:
                        for a in assessment:
                            # get normal interview question
                            assessment_result = self._get_assessment_result(assessment_id, asesor_id)
                            if assessment_result:
                                for ar in assessment_result:
                                    answer = self.env['sis.bs.opsi_jawaban'].search([
                                        ('pertanyaan', '=', ar.soal.id), ('is_correct', '=', True)
                                    ])
                                    # untuk get list pertanyaan - start
                                    data_temp = {
                                        'id': ar.soal.id or '',
                                        'question': ar.soal.question or '',
                                        'answerOption': answer[0].answer or '',
                                        'isAnswered': ar.is_answered,
                                        'isCompetent': ar.is_competent,
                                        'isAdditional': False
                                    }
                                    data_pertanyaan.append(data_temp)
                                    # untuk get list pertanyaan - end
                            else:
                                data_pertanyaan = self._get_question_list(a.skema_uji.id)

                            # get interview additional question
                            additional_question = self.env['sis.assessment.additional_question'].search(
                                [('assessment', '=', assessment_id), ('asesor', '=', asesor_id)])
                            if additional_question:
                                for aq in additional_question:
                                    # untuk get list addtional question - start
                                    data_temp = {
                                        'id': 'add_' + str(aq.id) or '',
                                        'question': aq.soal or '',
                                        'answerOption': aq.jawaban or '',
                                        'isAnswered': aq.is_answered,
                                        'isCompetent': aq.is_competent,
                                        'isAdditional': True
                                    }
                                    data_pertanyaan.append(data_temp)
                                    # untuk get list addtional question - end

                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat melihat daftar pertanyaan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_pertanyaan:
                return self._general_return(200, 'success', data_pertanyaan)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def update_interview_question(self, user_type, user_id):
        try:
            data_question = []

            if user_type and user_id:
                if user_type == 'asesor':
                    demo_ids = self._get_demo_ids()
                    assessment_id = demo_ids['assessment']
                    asesor_id = demo_ids['asesor']
                    assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat mengubah daftar pertanyaan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            return self._general_return(200, 'success', data_question)
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def add_interview_question(self, user_type, user_id):
        try:
            data_question = []

            if user_type and user_id:
                if user_type == 'asesor':
                    print ('asesor')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat membuat daftar pertanyaan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            return self._general_return(200, 'success', data_question)
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_interview_review(self, user_type, user_id):
        try:
            data_review = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                asesor_id = demo_ids['asesor']
                assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                if assessment:
                    assessment_review = self.env['sis.assessment.result.review'].search([
                        ('assessment', '=', assessment_id), ('asesor', '=', asesor_id)
                    ])
                    if assessment_review:
                        for ar in assessment_review:
                            data_review = {
                                'id': ar.id or '',
                                'reviewNotes': ar.note or ''
                            }
                    else:
                        return self._general_return(200, 'RPC:Data umpan balik tidak ditemukan.')
                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_review:
                return self._general_return(200, 'success', data_review)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def add_interview_review(self, user_type, user_id):
        try:
            data_review = []

            if user_type and user_id:
                if user_type == 'asesor':
                    print ('asesor')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat menambahkan umpan balik atas setiap asesmen.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            return self._general_return(200, 'success', data_review)
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_interview_recommendation(self, user_type, user_id):
        try:
            data_recommendation = data_review = []

            if user_type and user_id:
                demo_ids = self._get_demo_ids()
                assessment_id = demo_ids['assessment']
                asesor_id = demo_ids['asesor']
                assessment = self.env['sis.assessment'].search([('id', '=', assessment_id)])
                if assessment:
                    for a in assessment:
                        assessment_review = self.env['sis.assessment.result.review'].search([('assessment', '=', assessment_id)])
                        if assessment_review:
                            for ar in assessment_review:
                                data_temp = {
                                    'asesor': ar.asesor.id or '',
                                    'asesorName': ar.asesor.name or '',
                                    'competentScore': ar.total_correct or '',
                                    'notcompetentScore': ar.total_wrong,
                                    'reviewNotes': ar.note,
                                    'isCompleted': True
                                }
                                data_review.append(data_temp)

                        data_recommendation = {
                            'id': assessment_id or '',
                            'isCompetent': a.is_competent or '',
                            'isAsesorCompleted': a.is_asesor_recomendation_completed or '',
                            'isAsesiCompleted': a.is_asesi_recomendation_completed or '',
                            'isConsidered': a.is_consider,
                            'ConsideredMessage': a.consider_message,
                            'cancelNotes': a.cancel_message,
                            'reviews': data_review
                        }
                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_recommendation:
                return self._general_return(200, 'success', data_recommendation)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def update_interview_recommendation(self, user_type, user_id):
        try:
            if user_type and user_id:
                print ('asesor')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            return self._general_return(200, 'success', [])
        except Exception as err:
            return self._general_return(500, str(err))


    ####################################################################################################################
    # CUSTOM FUNCTION - START
    ####################################################################################################################
    @api.model
    def _add_interview_document(self, user_id, interview_id):
        data_document = []

        if user_id and interview_id:
            documents = self.env['sis.kontak.dokumen'].search([('partner', '=', user_id)])
            for d in documents:
                # check if the doc exist. insert only if doesn't exist
                doc = self.env['sis.assessment.document'].search([
                    ('assessment', '=', interview_id), ('document', '=', d.id)
                ])
                if not doc:
                    data_temp = {
                        'document': d.id or '',
                        'assessment': interview_id or '',
                        'is_checked': True,
                    }
                    self.env['sis.assessment.document'].create(data_temp)
                    data_document.append(data_temp)

        if data_document:
            return data_document
        else:
            return 'RPC:Proses pembuatan data dokumen, gagal.'

    @api.model
    def _add_interview_portfolio(self, interview_id):
        data_portfolio = []
        id_schema = ''

        if interview_id:
            interview = self.env['sis.assessment'].search([('id', '=', interview_id)])
            for i in interview:
                id_schema = i.skema_sertifikasi.id

            portfolios = self.env['sis.md.skema_sertifikasi.portfolio'].search([
                ('active', '=', True), ('id_schema', '=', id_schema)
            ])

            for p in portfolios:
                # check if the portfolio exist. insert only if doesn't exist
                doc = self.env['sis.assessment.portfolio'].search([
                    ('assessment', '=', interview_id), ('portfolio_question', '=', p.id)
                ])

                if not doc:
                    data_temp = {
                        'assessment': interview_id or '',
                        'portfolio_category': p.id_portfolio_category.id or '',
                        'portfolio_question': p.id or '',
                        'is_competent': True,
                        'is_checked': True,
                    }
                    self.env['sis.assessment.portfolio'].create(data_temp)
                    data_portfolio.append(data_temp)

        if data_portfolio:
            return data_portfolio
        else:
            return 'RPC:Terdapat kesalahan pada data yang dibutuhkan.'

    @api.model
    def _add_interview_hasil_uji(self, interview_id):
        interview = self.env['sis.assessment'].search([('id', '=', interview_id)])
        for i in interview:
            if i.is_competent:
                score = 100
                state = 'competent'
            else:
                score = 50
                state = 'not_competent'

            # create hasil uji
            data_temp = {
                'score': score,
                'total_correct': 0,
                'total_wrong': 0,
                'start_time': i.actual_start_time,
                'end_time': i.actual_end_time,
                'state': state,
                'is_approved': False,
                'peserta_uji': i.peserta.id,
                'asesor1': i.asesor_1.id,
                'asesor2': i.asesor_2.id,
                'kegiatan': i.kegiatan.id,
                'skema_uji': i.skema_uji.id,
                'skema_sertifikasi': i.skema_sertifikasi.id,
                'assessment': interview_id
            }
            self.env['sis.test.hasil_uji'].create(data_temp)

    def _get_interview_by_kegiatan_sesi_peserta(self, kegiatan_id, sesi_id, asesi_id):
        data_interview = []
        interview = self.env['sis.assessment'].search([
            ('kegiatan', '=', kegiatan_id), ('kegiatan_sesi', '=', sesi_id), ('peserta', '=', asesi_id)
        ])

        if interview:
            for i in interview:
                data_interview = i

        return data_interview

    def _get_inteview_detail(self, user_type, user_id, data, check_user=False, tuk=None):
        role = 'asesor1'

        # get asesor assessment complete status
        asesor_assessment_completed = True

        # get asesor review complete status
        asesor_review_completed = True

        data_interview = {
            'id': data.id or '',
            'name': data.peserta.name or '',
            'nia': data.peserta.nia or '',
            'nik': data.peserta.nik or '',
            'date': data.tanggal_uji or '',
            'startTime': data.start_time,
            'endTime': data.end_time,
            'status': data.state,
            'number': data.kegiatan_skema.skema_sertifikasi.no_schema or '',
            'method': {
                'id': data.kegiatan_skema.metode_uji.id or '',
                'name': data.kegiatan_skema.metode_uji.name or ''
            },
            'session': {
                'id': data.kegiatan_sesi.id or '',
                'name': data.kegiatan_sesi.name or '',
                'startTime': data.kegiatan_sesi.waktu_uji_mulai or '',
                'endTime': data.kegiatan_sesi.waktu_uji_akhir or '',
                'time_zone': data.kegiatan.tuk.zona_waktu or ''
            },
            'institution': {
                'id': data.peserta.institusi.id or '',
                'name': data.peserta.institusi.name or ''
            },
            'level': {
                #'id': 1 or '',  # no id available. we get the label only instead
                'id': data.skema_sertifikasi.id,
                'name': data.kegiatan_skema.bidang_uji_level or ''
            },
            'language': {
                'id': 1 or '',
                'name': 'indonesia' or ''  # temporary hardcode
            },
            'place': {
                'id': data.kegiatan.tuk.id or '',
                'name': data.kegiatan.tuk.name or ''
            },
            'activeAsesor': {
                'id': data.active_asesor.id or '',
                'name': data.active_asesor.name or ''
            },
            'asesor1': {
                'id': data.asesor_1.id or '',
                'name': data.asesor_1.name or '',
                'placeDetail': data.tuk_asesor_1 or ''
            },
            'asesor2': {
                'id': data.asesor_2.id or '',
                'name': data.asesor_2.name or '',
                'placeDetail': data.tuk_asesor_2 or ''
            },
            'activity': {
                'id': data.kegiatan.id or '',
                'name': data.kegiatan.name or ''
            },
            'expert': {
                'id': data.kegiatan_peserta.expert.id or '',
                'name': data.kegiatan_peserta.expert.name or '',
                'placeDetail': data.tuk_expert or ''
            },
            'asesiId': data.peserta.id,
            'asesiPlaceDetail': data.tuk_asesi or '',
            'role': role,
            'meetUrl': data.kegiatan_peserta.meet_url or '',
            'meetDesc': data.kegiatan_peserta.meet_description or '',
            'isAsesorDataCompleted': data.is_asesor_data_completed or False,
            'isAsesorPortfolioCompleted': data.is_asesor_portfolio_completed or False,
            'isAsesorAssessmentCompleted': asesor_assessment_completed or False,
            'isAsesorReviewCompleted': asesor_review_completed or False,
            'isAsesorRecommendationCompleted': data.is_asesor_recomendation_completed or False,
            'isAsesorCompleted': data.is_asesor_completed or False,
            'isCompetent': data.is_competent or False,
            'isConsider': data.is_consider or False,
            'isAsesiPortfolioCompleted': data.is_asesi_portfolio_completed or False,
            'isAsesiAssessmentCompleted': data.is_asesi_assessment_completed or False,
            'isAsesiRecommendationCompleted': data.is_asesi_recomendation_completed or False,
            'isFastTrack': data.is_fast_track,
            'tukAsesi': data.tuk_asesi,
            'tukAsesor1': data.tuk_asesor_1,
            'tukAsesor2': data.tuk_asesor_2
        }

        return data_interview

    def _check_valid_user(self, user_type, user_id, data):
        if user_type == 'asesor':
            if user_id != data.asesor_1.id and user_id != data.asesor_2.id:
                return self._general_return(400, 'invalid asesor')
        else:
            if user_id != data.peserta.id:
                return self._general_return(400, 'invalid asesi')
        return ''

    def _check_valid_asesor(self, user_type, user_id, kegiatan_id, sesi_id, id=None):
        if user_type == 'asesor':
            if id:
                asesor = self.env['sis.assessment'].search(
                    [('id', '=', id),
                    '|', ('asesor_1', '=', user_id), ('asesor_2', '=', user_id)]
                )
            else:
                asesor = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', kegiatan_id), ('sesi', '=', sesi_id),
                    '|', ('asesor_1', '=', user_id), ('asesor_2', '=', user_id)
                ])

            if not asesor:
                return self._general_return(400, 'RPC:Data Asesor tidak terdaftar pada kegiatan ini.')
        return ''

    def _check_valid_asesi(self, user_type, user_id, kegiatan_id, sesi_id, id=None):
        if user_type == 'asesi':
            if id:
                asesor = self.env['sis.assessment'].search(
                    [('id', '=', id), ('peserta', '=', user_id)]
                )
            else:
                asesor = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', kegiatan_id), ('sesi', '=', sesi_id), ('peserta', '=', user_id)
                ])

            if not asesor:
                return self._general_return(400, 'RPC:Data Asesi tidak terdaftar pada kegiatan ini.')
        return ''

    def _is_asesor_or_asesi(self, user_type):
        # pic is not needed in current e-assessment flow
        if user_type == 'asesor' or user_type == 'asesi':
            return ''
        return self._general_return(400, 'RPC:Terdapat kesalahan pada tipe user Anda.')

    def _validate_user(self, user_type, user_id, kegiatan_id, sesi_id, id=None):
        invalid_user_type = self._is_asesor_or_asesi(user_type)
        if invalid_user_type:
            return invalid_user_type

        invalid_asesor = self._check_valid_asesor(user_type, user_id, kegiatan_id, sesi_id, id)
        if invalid_asesor:
            return invalid_asesor

        invalid_asesi = self._check_valid_asesi(user_type, user_id, kegiatan_id, sesi_id, id)
        if invalid_asesi:
            return invalid_asesi

        return ''

    def _get_question_list(self, skema_uji_id):
        data_pertanyaan = []
        total_questions_displayed = 50

        skema_uji = self.env['sis.bs.skema_uji'].search([('id', '=', skema_uji_id)])
        if skema_uji:
            for su in skema_uji:
                total_questions_displayed = su.total_questions_displayed

        sql2 = '''
            select p.id, p.question, j.answer FROM sis_bs_pertanyaan p
            LEFT JOIN sis_bs_opsi_jawaban j ON p.id = j.pertanyaan 
            WHERE skema_uji = %s AND p.active = %s AND j.active = %s AND j.is_correct = %s
            LIMIT %s
        '''
        self._cr.execute(sql2, (skema_uji_id, True, True, True, total_questions_displayed))

        for data2 in self._cr.dictfetchall():
            # untuk get list pertanyaan - start
            data_temp = {
                'id': data2.get('id') or '',
                'question': data2.get('question') or '',
                'answerOption': data2.get('answer') or '',
                'isAnswered': False,
                'isCompetent': False,
                'isAdditional': False
            }
            data_pertanyaan.append(data_temp)
            # untuk get list pertanyaan - start
        return data_pertanyaan

    def _get_assessment_result(self, id, user_id, soal_id=None):
        if soal_id:
            assessment_result = self.env['sis.assessment.result'].search([
                ('assessment', '=', id), ('asesor', '=', user_id), ('soal', '=', soal_id)
            ])
        else:
            assessment_result = self.env['sis.assessment.result'].search([
                ('assessment', '=', id), ('asesor', '=', user_id)
            ])
        return assessment_result

    def _check_asesor_assessment_completed(self, id):
        count = 0
        sql = '''select COUNT(DISTINCT asesor) as total FROM sis_assessment_result WHERE assessment = ''' + str(id)
        self._cr.execute(sql)
        for data in self._cr.dictfetchall():
            count = data.get('total')

        return count

    def _check_asesor_review_completed(self, id):
        count = 0
        sql = '''select COUNT(DISTINCT asesor) as total FROM sis_assessment_result_review WHERE assessment = ''' + str(id)
        self._cr.execute(sql)
        for data in self._cr.dictfetchall():
            count = data.get('total')

        return count

    def _check_valid_sesi_time(self, tanggal_uji, start_time, end_time):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        current = (datetime.now() + timedelta(hours=7))  # ditambah 7 karena timezone server gmt +7
        current_time = current.strftime('%H:%M:%S')
        waktu_ujian_mulai = (current.replace(hour=0, minute=0, second=0) + timedelta(hours=start_time)).strftime('%H:%M:%S')
        waktu_ujian_akhir = (current.replace(hour=0, minute=0, second=0) + timedelta(hours=end_time)).strftime('%H:%M:%S')

        if tanggal_uji == today:
            #if (current_time >= waktu_ujian_mulai) and (current_time <= waktu_ujian_akhir):
            if current_time >= waktu_ujian_mulai:
                return True
        return False

    def _general_return(self, code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }
    ####################################################################################################################
    # CUSTOM FUNCTION - END
    ####################################################################################################################

