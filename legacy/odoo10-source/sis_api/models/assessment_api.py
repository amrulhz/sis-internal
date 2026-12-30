# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class AssessmentApi(models.Model):
    _name = 'sis.assessment.api'
    _description = 'SIS Assessment API'

    @api.model
    def get_interview_list(self, user_type, user_id, params=None, pagination=None):
        try:
            data_interview = []
            filters_data = {}
            peserta_count = 0
            is_past = False
            is_show = True
            query_filter = query_sort = ''
            sort_type = 'ASC'
            today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")

            if user_type and user_id:
                invalid_user_type = self._is_asesor_or_asesi(user_type)
                if invalid_user_type:
                    return invalid_user_type

                # for pagination
                if pagination:
                    page = int(pagination['page'])
                    per_page = int(pagination['perPage'])
                    offset = (page - 1) * per_page
                    limit = per_page
                else:
                    offset = 0
                    limit = 3
                    page = 1
                    per_page = 5
                query_paging = " OFFSET " + str(offset) + " LIMIT " + str(limit)

                # for interview search filter and sort
                if params:
                    if 'isPast' in params and params['isPast']:
                        is_past = params['isPast']
                    filters_data['isPast'] = is_past

                    if 'activityId' in params:
                        query_filter = query_filter + ' AND kegiatan = ' + str(params['activityId'])
                        filters_data['activityId'] = params['activityId']

                    if 'startDate' in params:
                        query_filter = query_filter + " AND sk.tanggal_uji >= '" + str(params['startDate']) + "'"
                        filters_data['startDate'] = params['startDate']

                    if 'endDate' in params:
                        query_filter = query_filter + " AND sk.tanggal_uji <= '" + str(params['endDate']) + "'"
                        filters_data['endDate'] = params['endDate']

                    if 'searchBy' in params and 'searchQuery' in params:
                        search_by = params['searchBy']
                        if search_by == 'asesiName':
                            search_by = 'skp.nama_peserta'
                        if search_by == 'activityName':
                            search_by = 'sk.name'
                        if search_by == 'institutionName':
                            search_by = 'skp.institusi'
                        if search_by == 'schemaName':
                            search_by = 'sms.name'
                        if search_by == 'placeName':
                            search_by = 'smt.name'
                        query_filter = query_filter + " AND " + str(search_by) + " LIKE '%" + str(params['searchQuery']) + "%'"
                        filters_data['searchBy'] = search_by
                        filters_data['searchQuery'] = params['searchQuery']

                    if 'sortType' in params:
                        sort_type = params['sortType']

                    if 'sortBy' in params:
                        sort_by = params['sortBy']
                        if sort_by == 'date':
                            sort_by = 'sk.tanggal_uji'
                        if sort_by == 'status':
                            sort_by = 'sa.state'
                        if sort_by == 'asesiName':
                            sort_by = 'skp.nama_peserta'
                        if sort_by == 'activityName':
                            sort_by = 'sk.name'
                        if sort_by == 'institutionName':
                            sort_by = 'skp.institusi'
                        if sort_by == 'schemaName':
                            sort_by = 'sms.name'
                        if sort_by == 'placeName':
                            sort_by = 'smt.name'
                        query_sort = " ORDER BY " + str(sort_by) + " " + sort_type
                        filters_data['sortBy'] = sort_by
                        filters_data['sortType'] = sort_type

                if user_type == 'asesor':
                    query_user = "(skp.asesor_1 = " + str(user_id) + " OR " + " skp.asesor_2 = " + str(user_id) + ")"
                else:
                    query_user = "skp.peserta = " + str(user_id)

                if is_past:
                    query_assessment = "INNER JOIN sis_assessment sa ON sa.kegiatan = skp.kegiatan AND sa.peserta = skp.peserta AND sa.state IN ('completed', 'expired', 'cancelled')"
                else:
                    #query_assessment = "LEFT JOIN sis_assessment sa ON sa.kegiatan = skp.kegiatan AND sa.peserta = skp.peserta AND sa.state IN ('new', 'in_progress')"
                    query_assessment = "LEFT JOIN sis_assessment sa ON sa.kegiatan = skp.kegiatan AND sa.peserta = skp.peserta"

                if not is_past:
                    query_filter = query_filter + " AND sk.tanggal_uji >= '" + str(today) + "'"

                # FOR PAGINATION
                sql_count = '''SELECT COUNT(*) as total
                    FROM sis_kegiatan_peserta skp
                    LEFT JOIN sis_kegiatan sk ON sk.id = skp.kegiatan
                    LEFT JOIN sis_kegiatan_sesi sks ON sks.id = skp.sesi
                    LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = skp.skema
                    LEFT JOIN sis_md_tuk smt ON smt.id = sk.tuk
                    ''' + query_assessment + '''
                    WHERE ''' + query_user + ''' AND sk.state = 'approved' 
                    AND skp.state IN ('approved', 'attend') AND skp.metode_uji_code = 'EAS'
                ''' + query_filter
                self._cr.execute(sql_count)
                for data_count in self._cr.dictfetchall():
                    peserta_count = data_count.get('total')
                total_data = peserta_count
                total_page = math.ceil(float(total_data)/float(limit))

                pagination_data = {
                    'page': int(page),
                    'perPage': int(per_page),
                    'totalPage': int(total_page),
                    'totalData': int(total_data)
                }

                # GET THE DATA
                sql = '''SELECT skp.id as peserta_kegiatan_id, skp.kegiatan, skp.peserta, sa.id as assess_id, 
                    sa.tuk_asesi, sa.tuk_asesor_1, sa.tuk_asesor_2, sa.state as assess_status, 
                    skp.nama_peserta, sa.is_asesor_data_completed, sa.is_consider
                    FROM sis_kegiatan_peserta skp
                    LEFT JOIN sis_kegiatan sk ON sk.id = skp.kegiatan
                    LEFT JOIN sis_kegiatan_sesi sks ON sks.id = skp.sesi
                    LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = skp.skema
                    LEFT JOIN sis_md_tuk smt ON smt.id = sk.tuk
                    ''' + query_assessment + '''
                    WHERE ''' + query_user + ''' AND sk.state = 'approved' 
                    AND skp.state IN ('approved', 'attend') AND skp.metode_uji_code = 'EAS'
                ''' + query_filter + query_sort + query_paging
                self._cr.execute(sql)
                for data in self._cr.dictfetchall():
                    interview_id = data.get('assess_id') or ''
                    interview_state = data.get('assess_status') or 'new'
                    tuk_asesi = data.get('tuk_asesi') or ''
                    tuk_asesor_1 = data.get('tuk_asesor_1') or ''
                    tuk_asesor_2 = data.get('tuk_asesor_2') or ''
                    is_asesor_data_completed = data.get('is_asesor_data_completed') or False
                    is_consider = data.get('is_consider') or False

                    if interview_id and (interview_state == 'completed' or interview_state == 'cancelled' or interview_state == 'expired'):
                        interview_button = False
                    else:
                        interview_button = True

                    pesertas = self.env['sis.kegiatan.peserta'].search([('id', '=', data.get('peserta_kegiatan_id'))])
                    for p in pesertas:
                        meet_url = meet_description = ''
                        # is_past used for history interview listing, so no need to validate session time
                        if not is_past:
                            meet_url = p.meet_url or ''
                            meet_description = p.meet_description or ''

                            valid_sesi_time = self._check_valid_sesi_time(p.tanggal_uji, p.sesi.waktu_uji_mulai, p.sesi.waktu_uji_akhir)
                            if not valid_sesi_time:
                                interview_button = False
                            if user_type == 'asesi':
                                if interview_id and is_asesor_data_completed is False:
                                    interview_button = False
                                elif interview_id == '':
                                    interview_button = False

                        # if is_past:
                        #     if interview_id == '':
                        #         is_show = False

                        if is_show:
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
                                'isButtonEnabled': interview_button,
                                'role': role or '',
                                'placeDetail': place_detail or '',
                                'isFastTrack': p.is_fast_track,
                                'meetUrl': meet_url,
                                'meetDesc': meet_description,
                                'isConsider': is_consider or False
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
    def get_interview_detail(self, user_type, user_id, id):
        try:
            data_interview = []

            if user_type and user_id and id:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id)])
                for a in assessment:
                    if a.state == 'new' or a.state == 'in_progress':
                        # asesi hanya bisa mulai interview jika asesor sudah mulai atau sudah review dokumen
                        if (user_type == 'asesi' and a.is_asesor_data_completed) or user_type == 'asesor':
                            valid_sesi_time = self._check_valid_sesi_time(a.tanggal_uji, a.start_time, a.end_time)
                            if valid_sesi_time:
                                data_interview = self._get_inteview_detail(user_type, user_id, a, True)
                            else:
                                return self._general_return(400, 'RPC:Sesi Asesmen telah berakhir.')
                        else:
                            return self._general_return(200, 'RPC:Mohon tunggu proses pengecekan dari Asesor.')
                    else:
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
    def add_interview(self, user_type, user_id, kegiatan_id, sesi_id, asesi_id, tuk=None):
        try:
            data_interview = []
            skema_uji = ''

            if user_type and user_id and kegiatan_id and sesi_id and asesi_id:
                invalid_user = self._validate_user(user_type, user_id, kegiatan_id, sesi_id)
                if invalid_user:
                    return invalid_user

                # check interview exist. if exist, don't insert, but return the id
                interview = self._get_interview_by_kegiatan_sesi_peserta(kegiatan_id, sesi_id, asesi_id)
                if interview:
                    for a in interview:
                        # asesi hanya bisa mulai interview jika asesor sudah mula atau sudah review dokumen
                        if (user_type == 'asesi' and a.is_asesor_data_completed) or user_type == 'asesor':
                            if a.state == 'new' or a.state == 'in_progress':
                                valid_sesi_time = self._check_valid_sesi_time(a.tanggal_uji, a.start_time, a.end_time)
                                if valid_sesi_time:
                                    data_interview = self._get_inteview_detail(user_type, user_id, a, False, tuk)
                                else:
                                    return self._general_return(400, 'RPC:Sesi Asesmen telah berakhir.')
                            else:
                                return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
                        else:
                            return self._general_return(200, 'RPC:Mohon tunggu proses pengecekan dari Asesor lain.')
                else:
                    # only asesor can add interview
                    if user_type == 'asesor':
                        # get detail data from peserta kegiatan
                        peserta = self.env['sis.kegiatan.peserta'].search([
                            ('kegiatan', '=', kegiatan_id), ('sesi', '=', sesi_id),
                            ('peserta', '=', asesi_id), ('metode_uji_code', '=', 'EAS')
                        ])

                        if peserta:
                            for p in peserta:
                                tuk_asesor_1 = tuk_asesor_2 = ''
                                active_asesor = user_id
                                actual_start_time = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
                                bs = self.env['sis.bs.skema_uji'].search([('skema_sertifikasi', '=', p.skema_sertifikasi_id)])
                                for b in bs:
                                    skema_uji = b.id or ''

                                # get tuk asesor
                                if p.sesi.asesor_1.id == user_id:
                                    tuk_asesor_1 = tuk or ''
                                else:
                                    tuk_asesor_2 = tuk or ''

                                data_interview = {
                                    'peserta': p.peserta.id or '',
                                    'institusi': p.institusi2.id or '',
                                    'kegiatan': p.kegiatan.id or '',
                                    'kegiatan_sesi': p.sesi.id or '',
                                    'kegiatan_peserta': p.id or '',
                                    'kegiatan_skema': p.skema_sertifikasi.id or '',
                                    'skema_sertifikasi': p.skema_sertifikasi_id or '',
                                    'skema_uji': skema_uji or '',
                                    'tanggal_uji': p.kegiatan.tanggal_uji or '',
                                    'start_time': p.sesi.waktu_uji_mulai or '',
                                    'end_time': p.sesi.waktu_uji_akhir or '',
                                    'asesor_1': p.asesor_1.id or '',
                                    'asesor_2': p.asesor_2.id or '',
                                    'tuk_asesor_1': tuk_asesor_1 or '',
                                    'tuk_asesor_2': tuk_asesor_2 or '',
                                    'active_asesor': active_asesor or '',
                                    'expert': p.expert.id or '',
                                    'state': 'in_progress',
                                    'is_asesor_data_completed': False,
                                    'is_asesor_portfolio_completed': False,
                                    'is_asesor_assessment_completed': False,
                                    'is_asesor_recomendation_completed': False,
                                    'is_asesi_portfolio_completed': False,
                                    'is_asesi_assessment_completed': False,
                                    'is_asesi_recomendation_completed': False,
                                    'is_competent': False,
                                    'is_consider': False,
                                    'actual_start_time': actual_start_time,
                                    'is_fast_track': p.is_fast_track
                                }
                                interview = self.env['sis.assessment'].create(data_interview)

                                # return interview detail after insert new interview
                                if interview:
                                    assessment = self.env['sis.assessment'].search([('id', '=', interview.id)])
                                    for a in assessment:
                                        data_interview = self._get_inteview_detail(user_type, user_id, a)
                        else:
                            return self._general_return(400, 'RPC:Data kegiatan tidak ditemukan.')
                    else:
                        return self._general_return(400, 'RPC:Hanya Asesor yang dapat memulai Asesmen')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_interview:
                return self._general_return(200, 'success', data_interview)
            else:
                return self._general_return(400, 'RPC:Proses pembuatan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def update_interview_detail(self, user_type, user_id, id, data):
        try:
            data_interview = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                # update process
                assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                if assessment:
                    for a in assessment:
                        if 'status' in data and data['status']:
                            a.write({'state': data['status']})
                            if (data['status'] == 'cancelled' or data['status'] == 'pending') and 'cancelNotes' in data:
                                a.write({'cancel_message': data['cancelNotes']})
                                a.write({'is_asesor_portfolio_completed': True})
                                a.write({'is_asesor_assessment_completed': True})
                                a.write({'is_asesor_recomendation_completed': True})
                                a.write({'is_asesi_assessment_completed': True})
                        if 'isCompetent' in data:
                            a.write({'is_competent': data['isCompetent']})
                        if 'isConsider' in data:
                            a.write({'is_consider': data['isConsider']})
                        if 'finalMessage' in data:
                            a.write({'final_message': data['finalMessage']})

                        # Asesor state update
                        if 'isAsesorDataCompleted' in data:
                            a.write({'is_asesor_data_completed': data['isAsesorDataCompleted']})
                            if data['isAsesorDataCompleted']:
                                self._add_interview_document(a.peserta.id, id) # insert interview document

                        if 'isAsesorPortfolioCompleted' in data:
                            if a.is_asesor_data_completed:
                                a.write({'is_asesor_portfolio_completed': data['isAsesorPortfolioCompleted']})
                                if data['isAsesorPortfolioCompleted']:
                                    self._add_interview_portfolio(id) # insert interview portfolio

                        if 'isAsesorCVPCompleted' in data:
                            a.write({'is_asesor_cvp_completed': data['isAsesorCVPCompleted']})

                        if 'isAsesorInterviewQuestionCompleted' in data:
                            a.write({'is_interview_question_completed': data['isAsesorInterviewQuestionCompleted']})

                        if 'isAsesiFeedbackCompleted' in data:
                            a.write({'is_asesi_feedback_completed': data['isAsesiFeedbackCompleted']})

                        if 'isAsesorAssessmentCompleted' in data:
                            if a.is_asesor_portfolio_completed:
                                can_update_asesor_assessment_completed = self._check_asesor_assessment_completed(id)
                                if can_update_asesor_assessment_completed > 1:
                                    a.write({'is_asesor_assessment_completed': data['isAsesorAssessmentCompleted']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses review portofolio dari Asesor lain.')

                        if 'isAsesorRecommendationCompleted' in data:
                            if a.is_asesor_assessment_completed:
                                a.write({'is_asesor_recomendation_completed': data['isAsesorRecommendationCompleted']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses rekomendasi dari Asesor 1.')

                        if 'isAsesorReviewCompleted' in data:
                            if a.is_asesor_assessment_completed:
                            #if a.is_asesor_portfolio_completed:
                                can_update_asesor_review_completed = self._check_asesor_review_completed(id)
                                if can_update_asesor_review_completed > 1:
                                    a.write({'is_asesor_review_completed': data['isAsesorReviewCompleted']})
                                    a.write({'is_asesor_completed': data['isCompletedByAsesor']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses review asesmen dari Asesor.')

                        if 'isAsesorCompleted' in data:
                            a.write({'is_asesor_completed': data['RPC:isAsesorCompleted']})

                        # Asesi state update
                        if 'isAsesiPortfolioCompleted' in data:
                            if a.is_asesor_portfolio_completed:
                                a.write({'is_asesi_portfolio_completed': data['isAsesiPortfolioCompleted']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses review portofolio dari Asesor.')

                        if 'isAsesiAssessmentCompleted' in data:
                            if a.is_asesor_assessment_completed and a.is_asesor_recomendation_completed:
                                a.write({'is_asesi_assessment_completed': data['isAsesiAssessmentCompleted']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses asesmen dan rekomendasi dari Asesor.')

                        if 'isAsesiRecommendationCompleted' in data:
                            if a.is_asesor_recomendation_completed:
                                a.write({'is_asesi_recomendation_completed': data['isAsesiRecommendationCompleted']})
                            else:
                                return self._general_return(200, 'RPC:Mohon tunggu proses rekomendasi dari Asesor.')

                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')

                # return interview detail after update interview
                assessment = self.env['sis.assessment'].search([('id', '=', id)])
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
    def get_interview_document(self, user_type, user_id, interview_id, asesi_id):
        try:
            data_document = []

            if user_type and user_id and interview_id and asesi_id:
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
    def get_interview_portfolio(self, user_type, user_id, id):
        try:
            data_portfolio_category = []
            skema_sertifikasi_id = ''

            if user_type and user_id and id:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', id)])
                    if assessment:
                        for a in assessment:
                            skema_sertifikasi_id = a.skema_sertifikasi.id
                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')

                    categories = self.env['sis.md.portfolio.category'].search([('active', '=', True)])
                    for c in categories:
                        portfolios = []
                        interview_portfolios = self.env['sis.assessment.portfolio'].search([('assessment', '=', id), ('portfolio_category', '=', c.id)])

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
    def get_interview_question(self, user_type, user_id, id):
        try:
            data_pertanyaan = []

            if user_type and user_id and id:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', id)])
                    if assessment:
                        for a in assessment:
                            # get normal interview question
                            assessment_result = self._get_assessment_result(id, user_id)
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
                                [('assessment', '=', id), ('asesor', '=', user_id)])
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
    def update_interview_question(self, user_type, user_id, id, data):
        try:
            data_question = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                    if assessment:
                        for d in data:
                            # normal question
                            if 'isAdditional' in d and d['isAdditional']:
                                d['id'] = d['id'].replace("add_", "")
                                data_temp = {
                                    'asesor': user_id or '',
                                    #'soal': d['question'] or '',
                                    'is_answered': d['isAnswered'],
                                    'is_competent': d['isCompetent'],
                                    'assessment': id or ''
                                }

                                additional_question = self.env['sis.assessment.additional_question'].search(
                                    [('assessment', '=', id), ('asesor', '=', user_id)])
                                if additional_question:
                                    for aq in additional_question:
                                        aq.write({'is_answered': d['isAnswered']})
                                        aq.write({'is_competent': d['isCompetent']})
                                        data_temp['soal'] = aq.soal
                                # else:
                                #     self.env['sis.assessment.additional_question'].create(data_temp)
                                data_question.append(data_temp)
                            # additional question
                            else:
                                data_temp = {
                                    'asesor': user_id or '',
                                    'soal': d['id'] or '',
                                    'is_answered': d['isAnswered'],
                                    'is_competent': d['isCompetent'],
                                    'assessment': id or ''
                                }

                                assessment_result = self._get_assessment_result(id, user_id, d['id'])
                                if assessment_result:
                                    for result in assessment_result:
                                        result.write({'is_answered': d['isAnswered']})
                                        result.write({'is_competent': d['isCompetent']})
                                else:
                                    self.env['sis.assessment.result'].create(data_temp)
                                data_question.append(data_temp)
                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat mengubah daftar pertanyaan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_question:
                return self._general_return(200, 'success', data_question)
            else:
                return self._general_return(400, 'RPC:Proses perubahan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def add_interview_question(self, user_type, user_id, id, data):
        try:
            data_question = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                    if assessment:
                        data_question = {
                            'asesor': user_id or '',
                            'soal':  data['question'] or '',
                            'jawaban':  data['answerOption'] or '',
                            'is_answered': data['isAnswered'] or False,
                            'is_competent': data['isCompetent'] or False,
                            'assessment': id or ''
                        }
                        self.env['sis.assessment.additional_question'].create(data_question)
                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat membuat daftar pertanyaan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_question:
                return self._general_return(200, 'success', data_question)
            else:
                return self._general_return(400, 'RPC:Proses pembuatan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_interview_review(self, user_type, user_id, id):
        try:
            data_review = []

            if user_type and user_id and id:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id)])
                if assessment:
                    assessment_review = self.env['sis.assessment.result.review'].search([
                        ('assessment', '=', id), ('asesor', '=', user_id)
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
    def add_interview_review(self, user_type, user_id, id, data):
        try:
            data_review = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                if user_type == 'asesor':
                    assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                    if assessment:
                        #result_review = self.env['sis.assessment.result.review'].search([('assessment', '=', id), ('asesor', '=', user_id)])
                        #if not result_review:
                        data_temp = {}
                        result_1 = self.env['sis.assessment.result'].search([('assessment', '=', id), ('asesor', '=', user_id)])
                        result_2 = self.env['sis.assessment.result'].search([
                            ('assessment', '=', id), ('asesor', '=', user_id),
                            ('is_answered', '=', True), ('is_competent', '=', True)
                        ])
                        total_question = len(result_1)
                        total_correct = len(result_2)
                        total_wrong = total_question - total_correct

                        # get additional question
                        additional_question = self.env['sis.assessment.additional_question'].search([('assessment', '=', id), ('asesor', '=', user_id)])
                        if additional_question:
                            for aq in additional_question:
                                total_question = total_question + 1
                                if aq.is_answered and aq.is_competent:
                                    total_correct = total_correct + 1
                                else:
                                    total_wrong = total_wrong + 1

                        review = self.env['sis.assessment.result.review'].search([('assessment', '=', id), ('asesor', '=', user_id)])
                        if not review:
                            data_temp = {
                                'asesor': user_id or '',
                                'note': data['reviewNotes'] or '',
                                'total_correct': total_correct or 0,
                                'total_wrong': total_wrong or 0,
                                'assessment': id or ''
                            }
                            self.env['sis.assessment.result.review'].create(data_temp)
                        data_review.append(data_temp)
                        #else:
                        #    return self._general_return(400, 'RPC:Asesor hanya dapat mengirimkan umpan balik 1x pada setiap asesmen.')
                    else:
                        return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
                else:
                    return self._general_return(400, 'RPC:Hanya Asesor yang dapat menambahkan umpan balik atas setiap asesmen.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            return self._general_return(200, 'success', data_review)
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_interview_recommendation(self, user_type, user_id, id):
        try:
            data_recommendation = data_review = []

            if user_type and user_id and id:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id)])
                if assessment:
                    for a in assessment:
                        assessment_review = self.env['sis.assessment.result.review'].search([('assessment', '=', id)])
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
                            'id': id or '',
                            'isCompetent': a.is_competent or '',
                            'isAsesorCompleted': a.is_asesor_recomendation_completed or '',
                            'isAsesiCompleted': a.is_asesi_recomendation_completed or '',
                            'isConsidered': a.is_consider,
                            'ConsideredMessage': a.consider_message,
                            'cancelNotes': a.cancel_message,
                            'finalMessage': a.final_message,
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
    def update_interview_recommendation(self, user_type, user_id, id, data):
        try:
            data_recommendation = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                if assessment:
                    for a in assessment:
                        if 'isCompetent' in data:
                            a.write({'is_competent': data['isCompetent']})
                        if 'isConsider' in data:
                            a.write({'is_consider': data['isConsider']})
                        if 'considerMessage' in data:
                            a.write({'consider_message': data['considerMessage']})
                        if 'isCompletedByAsesor' in data:
                            if user_type == 'asesor':
                                if data['isCompletedByAsesor']:
                                    a.write({'is_asesor_recomendation_completed': data['isCompletedByAsesor']})
                                    #a.write({'is_asesor_completed': data['isCompletedByAsesor']})
                            else:
                                return self._general_return(400, 'RPC:Terdapat kesalahan pada tipe user Anda.')
                        if 'isCompletedByAsesi' in data:
                            if user_type == 'asesi':
                                if data['isCompletedByAsesi'] and a.is_asesor_recomendation_completed:
                                    actual_end_time = datetime.now().strftime('%Y-%m-%d %H:%M:%S')
                                    a.write({'is_asesi_assessment_completed': True})
                                    a.write({'is_asesi_recomendation_completed': data['isCompletedByAsesi']})
                                    a.write({'state': 'completed'})
                                    a.write({'actual_end_time': actual_end_time})
                                    # create hasil uji
                                    self._add_interview_hasil_uji(id)
                                else:
                                    return self._general_return(200, 'RPC:Mohon tunggu proses rekomendasi dari Asesor.')
                            else:
                                return self._general_return(400, 'RPC:Terdapat kesalahan pada tipe user Anda.')

                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data:
                return self._general_return(200, 'success', data)
            else:
                return self._general_return(400, 'RPC:Proses perubahan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))

    # PORTFOLIO / DOCUMENT QUESTION FORM (CVP) - START
    @api.model
    def get_interview_portfolio_question(self, user_type, user_id, interview_id):
        #try:
        data_document = []
        list_mandatory = []
        list_non_mandatory = []

        if user_type and user_id and interview_id:
            assessment = self.env['sis.assessment'].search([('id', '=', interview_id)])
            if assessment:
                for a in assessment:
                    interview_document_questions = self.env['sis.assessment.document_question'].search(
                        [('assessment', '=', interview_id)])
                    if interview_document_questions:
                        for i in interview_document_questions:
                            data_temp = {
                                'id': i.id,
                                'title': i.question or '',
                                'isValid': i.is_valid or False,
                                'isOriginal': i.is_original or False,
                                'isUpdated': i.is_new or False
                            }
                            if i.is_mandatory == True:
                                list_mandatory.append(data_temp)
                            else:
                                list_non_mandatory.append(data_temp)
                        data_document = {
                            'mandatory': list_mandatory,
                            'nonMandatory': list_non_mandatory,
                            'isCompetent': a.is_asesi_cvp_competent or False,
                            'notes': a.cvp_competent_notes or '',
                        }
                    else:
                        for a in assessment:
                            syarat_sertifikasi = self.env['sis.md.syarat_sertifikasi'].search(
                                [('id_schema', '=', a.skema_sertifikasi.id), ('tipe_kegiatan', '=', 'register')])
                            for ss in syarat_sertifikasi:
                                data_temp = {
                                    'id': ss.id,
                                    'title': ss.name or '',
                                    'isValid': '',
                                    'isOriginal': '',
                                    'isUpdated': ''
                                }
                                if ss.classification == 'mandatory':
                                    list_mandatory.append(data_temp)
                                else:
                                    list_non_mandatory.append(data_temp)
                        data_document = {
                            'mandatory': list_mandatory,
                            'nonMandatory': list_non_mandatory,
                            'isCompetent': '',
                            'notes': '',
                        }
            else:
                return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

        if data_document:
            return self._general_return(200, 'success', data_document)
        else:
            return self._general_return(200, 'RPC:Data tidak ditemukan.')
        #except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def add_interview_portfolio_question(self, user_type, user_id, id, data):
        #try:
        data_question = []

        if user_type and user_id and id and data:
            invalid_user = self._validate_user(user_type, user_id, None, None, id)
            if invalid_user:
                return invalid_user

            assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
            if assessment:
                for a in assessment:
                    for cvp in data['cvp']:
                        persyaratan = self.env['sis.md.syarat_sertifikasi'].search([('id', '=', cvp['id'])])
                        for p in persyaratan:
                            if p.classification == 'mandatory':
                                is_mandatory = True
                            else:
                                is_mandatory = False

                            data_question = {
                                'question': p.name or '',
                                'is_valid': cvp['isValid'] or False,
                                'is_original': cvp['isOriginal'] or False,
                                'is_new': cvp['isUpdated'] or False,
                                'is_mandatory': is_mandatory or False,
                                'assessment': id or ''
                            }
                            self.env['sis.assessment.document_question'].create(data_question)
                    a.write({'is_asesor_cvp_completed': True})
                    a.write({'is_asesi_cvp_competent': data['isCompetent']})
                    a.write({'cvp_competent_notes': data['notes']})
                    if data['isCompetent'] == False:
                        a.write({'state': 'failed'})
            else:
                return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

        if data_question:
            return self._general_return(200, 'success', data_question)
        else:
            return self._general_return(400, 'RPC:Proses pembuatan data, gagal.')
        #except Exception as err:
        #    return self._general_return(500, str(err))
    # PORTFOLIO / DOCUMENT QUESTION FORM (CVP) - END

    # PRE INTERVIEW QUESTION FORM - START
    @api.model
    def get_preinterview_question(self, user_type, user_id, interview_id):
        try:
            data_preinterview = []
            data_questions = []

            if user_type and user_id and interview_id:
                assessment = self.env['sis.assessment'].search([('id', '=', interview_id)])
                if assessment:
                    for a in assessment:
                        preinterview_questions = self.env['sis.assessment.preinterview_question'].search(
                            [('assessment', '=', interview_id)])
                        if preinterview_questions:
                            for i in preinterview_questions:
                                data_temp = {
                                    'id': i.id,
                                    'question': i.question or '',
                                    'isCompetent': i.answer or False
                                }
                                data_questions.append(data_temp)
                        else:
                            for a in assessment:
                                questions = self.env['sis.md.assessment_interview_question'].search(
                                    [('id_schema', '=', a.skema_sertifikasi.id), ('active', '=', True)])
                                for q in questions:
                                    data_temp = {
                                        'id': q.id,
                                        'question': q.name or '',
                                        'isCompetent': ''
                                    }
                                    data_questions.append(data_temp)

                        data_preinterview = {
                            'isCompetent': a.is_asesi_interview_questions_competent or '',
                            'questions': data_questions
                        }

                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_preinterview:
                return self._general_return(200, 'success', data_preinterview)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def add_preinterview_question(self, user_type, user_id, id, data):
        try:
            data_question = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                if assessment:
                    for a in assessment:
                        for q in data['questions']:
                            preinterview_questions = self.env['sis.md.assessment_interview_question'].search(
                                [('id', '=', q['id'])])
                            for i in preinterview_questions:
                                data_question = {
                                    'question': i.name or '',
                                    'answer': q['isCompetent'] or False,
                                    'assessment': id or ''
                                }
                                self.env['sis.assessment.preinterview_question'].create(data_question)
                        a.write({'is_interview_question_completed': True})
                        a.write({'is_asesi_interview_questions_competent': data['isCompetent']})
                        a.write({'is_asesor_portfolio_completed': True})
                        if data['isCompetent'] == False:
                            a.write({'state': 'completed'})
                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_question:
                return self._general_return(200, 'success', data_question)
            else:
                return self._general_return(400, 'RPC:Proses pembuatan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))
    # PRE INTERVIEW QUESTION FORM - END

    # FEEDBACK QUESTION FORM - START
    @api.model
    def get_interview_feedback_question(self, user_type, user_id, interview_id):
        #try:
        data_feedback = []
        data = []

        if user_type and user_id and interview_id:
            assessment = self.env['sis.assessment'].search([('id', '=', interview_id)])
            if assessment:
                for a in assessment:
                    interview_document_questions = self.env['sis.assessment.feedback_question'].search(
                        [('assessment', '=', interview_id)])
                    if interview_document_questions:
                        for i in interview_document_questions:
                            data_temp = {
                                'id': i.id,
                                'title': i.question or '',
                                'isAgree': i.answer or False,
                                'notes': i.note or ''
                            }
                            data_feedback.append(data_temp)
                    else:
                        documents = self.env['sis.md.assessment_feedback_question'].search([('active', '=', True)])
                        for d in documents:
                            data_temp = {
                                'id': d.id,
                                'title': d.name or '',
                                'isAgree': '',
                                'notes': '',
                            }
                            data_feedback.append(data_temp)

                    data = {
                        'notes': a.feedback_notes or '',
                        'feedbacks': data_feedback
                    }

            else:
                return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

        if data:
            return self._general_return(200, 'success', data)
        else:
            return self._general_return(200, 'RPC:Data tidak ditemukan.')
        #except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def add_interview_feedback_question(self, user_type, user_id, id, data):
        try:
            data_question = []

            if user_type and user_id and id and data:
                invalid_user = self._validate_user(user_type, user_id, None, None, id)
                if invalid_user:
                    return invalid_user

                assessment = self.env['sis.assessment'].search([('id', '=', id), ('state', 'in', ['new', 'in_progress'])])
                if assessment:
                    for a in assessment:
                        for f in data['feedbacks']:
                            documents = self.env['sis.md.assessment_feedback_question'].search([('id', '=', f['id']), ('active', '=', True)])
                            for d in documents:
                                data_question = {
                                    'question': d.name or '',
                                    'answer': f['isAgree'] or False,
                                    'note': f['notes'] or '',
                                    'assessment': id or ''
                                }
                                self.env['sis.assessment.feedback_question'].create(data_question)
                        a.write({'is_asesi_feedback_completed': True})
                        a.write({'feedback_notes': data['notes']})
                else:
                    return self._general_return(400, 'RPC:Data asesmen tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_question:
                return self._general_return(200, 'success', data_question)
            else:
                return self._general_return(400, 'RPC:Proses pembuatan data, gagal.')
        except Exception as err:
            return self._general_return(500, str(err))
    # FEEDBACK QUESTION FORM - END

    @api.model
    def get_peserta_list(self, user_type, user_id):
        try:
            data_review = []
            sql = '''
            SELECT nik, COUNT(nik) as total FROM sis_kontak_partner 
            WHERE active = 'true'
            GROUP BY nik
            HAVING COUNT(nik) > 1
            '''
            self._cr.execute(sql)
            for data in self._cr.dictfetchall():
                data_temp = {
                    'nik': data.get('nik') or '',
                    'total': data.get('total') or ''
                }
                data_review.append(data_temp)

            return self._general_return(200, 'success', data_review)
        except Exception as err:
            return self._general_return(500, str(err))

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

    ####################################################################################################################
    # CUSTOM FUNCTION - START
    ####################################################################################################################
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
        role = 'asesi'
        if user_type == 'asesor':
            if user_id == data.asesor_1.id:
                role = 'asesor1'
                if tuk:
                    data.write({'tuk_asesor_1': tuk})
            elif user_id == data.asesor_2.id:
                role = 'asesor2'
                if tuk:
                    data.write({'tuk_asesor_2': tuk})
            else:
                return self._general_return(500, 'invalid asesor')
        else:
            if check_user and user_id != data.peserta.id:
                return self._general_return(500, 'invalid asesi')
            elif tuk:
                data.write({'tuk_asesi': tuk})

        # get asesor assessment complete status
        asesor_assessment_completed = False
        if user_type == 'asesor':
            asesor = self.env['sis.assessment.result'].search([('assessment', '=', data.id), ('asesor', '=', user_id)])
            if asesor:
                asesor_assessment_completed = True

        # get asesor review complete status
        asesor_review_completed = False
        if user_type == 'asesor':
            asesor = self.env['sis.assessment.result.review'].search(
                [('assessment', '=', data.id), ('asesor', '=', user_id)])
            if asesor:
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
            'isAsesorCVPCompleted': data.is_asesor_cvp_completed or False,
            'isAsesiCVPCompetent': data.is_asesi_cvp_competent or False,
            'isAsesorInterviewQuestionCompleted': data.is_interview_question_completed or False,
            'isAsesiInterviewQuestionsCompetent': data.is_asesi_interview_questions_competent or False,
            'isAsesiFeedbackCompleted': data.is_asesi_feedback_completed or False,
            'isCompetent': data.is_competent or False,
            'isConsider': data.is_consider or False,
            'isAsesiPortfolioCompleted': data.is_asesi_portfolio_completed or False,
            'isAsesiAssessmentCompleted': data.is_asesi_assessment_completed or False,
            'isAsesiRecommendationCompleted': data.is_asesi_recomendation_completed or False,
            'isFastTrack': data.is_fast_track,
            'tukAsesi': data.tuk_asesi,
            'tukAsesor1': data.tuk_asesor_1,
            'tukAsesor2': data.tuk_asesor_2,
            'finalMessage': data.final_message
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

