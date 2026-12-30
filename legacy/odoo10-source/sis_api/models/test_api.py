# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from dateutil.relativedelta import relativedelta
import math
import logging
import string
_logger = logging.getLogger(__name__)

class TestApi(models.Model):
    _name = 'sis.test.api'
    _description = 'SIS Test API'

    @api.model
    def get_data_skema_uji(self, skema_sertifikasi, active, sector=2):
        data_skema = []
        data_pertanyaan = []

        if skema_sertifikasi:
            new_bank_soal = self.env['ir.config_parameter'].get_param('new_bank_soal')
            # soal baru
            if new_bank_soal == '1':
                print('new')
                sql = "select * FROM sis_bs_skema_uji WHERE skema_sertifikasi = %s and active = %s and state='approved' and is_had_komposisi is TRUE AND sector = %s LIMIT 1 "
                self._cr.execute(sql, (skema_sertifikasi, active, sector))
                soal = []
                for data in self._cr.dictfetchall():
                    skema_uji = self.env['sis.bs.skema_uji'].browse(data.get('id'))
                    skema_uji_id = data.get('id') or ''
                    for each in skema_uji.komposisi_aktif:
                        if not each.unit_kompetensi:
                            unit_kompetensi_clause = "AND unit_kompetensi is NULL"
                        else:
                            unit_kompetensi_clause = "AND unit_kompetensi = %s "%(each.unit_kompetensi.id)

                        if not each.jenis_soal:
                            jenis_soal_clause = "AND jenis_soal is NULL"
                        else:
                            jenis_soal_clause = "AND jenis_soal = %s "%(each.jenis_soal.id)

                        sql2 = ''' SELECT * FROM sis_bs_pertanyaan 
                                    WHERE skema_uji = %s 
                                     %s
                                     %s 
                                     AND active = %s 
                                     LIMIT %s ''' % (skema_uji_id, unit_kompetensi_clause, jenis_soal_clause, True, each.jumlah_soal)
                        self._cr.execute(sql2)
                        for eachdict in self._cr.dictfetchall():
                            soal.append(eachdict)
                    for data2 in soal:
                        # untuk get list opsi jawaban dan jawaban yang benar, disesuaikan dengan list pertanyaan - start
                        data_jawaban = []
                        data_jawaban_is_correct = []
                        sql3 = '''select * FROM sis_bs_opsi_jawaban WHERE pertanyaan = %s AND active = %s'''
                        self._cr.execute(sql3, (data2.get('id'), True))
                        for data3 in self._cr.dictfetchall():
                            data_jawaban_temp = {
                                'id': data3.get('id') or '',
                                'title': data3.get('answer') or '',
                                'is_correct': data3.get('is_correct') or ''
                            }
                            data_jawaban.append(data_jawaban_temp)

                            if (data3.get('is_correct')):
                                data_jawaban_is_correct_temp = {
                                    'id': data3.get('id') or '',
                                    'title': data3.get('answer') or ''
                                }
                                data_jawaban_is_correct.append(data_jawaban_is_correct_temp)
                        # untuk get list opsi jawaban dan jawaban yang benar, disesuaikan dengan list pertanyaan - end

                        # untuk get list pertanyaan - start
                        data_temp = {
                            'id': data2.get('id') or '',
                            'image': data2.get('image') or '',
                            'soal': data2.get('question') or '',
                            'jawaban': data_jawaban or [],
                            'correct': data_jawaban_is_correct or []
                        }
                        data_pertanyaan.append(data_temp)
                        # untuk get list pertanyaan - start

                    if len(soal) != skema_uji.total_questions_displayed:
                        return 'data not match : jumlah soal tidak sama dengan jumlah soal per sesi'

                    data_skema = {
                        'status': data.get('active') or '',
                        'data': data_pertanyaan or [],
                        'is_random_questions': data.get('is_random_questions') or '',
                        'is_random_answers': data.get('is_random_answers') or '',
                        'duration': data.get('duration') or ''
                    }
            # soal lama
            else:
                print('old')
                sql = "select * FROM sis_bs_skema_uji WHERE skema_sertifikasi = %s and active = %s LIMIT 1"
                self._cr.execute(sql, (skema_sertifikasi, active))
                for data in self._cr.dictfetchall():
                    skema_uji = data.get('id') or ''
                    sql2 = '''select * FROM sis_bs_pertanyaan WHERE skema_uji = %s AND active = %s'''
                    self._cr.execute(sql2, (skema_uji, True))

                    for data2 in self._cr.dictfetchall():
                        # untuk get list opsi jawaban dan jawaban yang benar, disesuaikan dengan list pertanyaan - start
                        data_jawaban = []
                        data_jawaban_is_correct = []
                        sql3 = '''select * FROM sis_bs_opsi_jawaban WHERE pertanyaan = %s AND active = %s'''
                        self._cr.execute(sql3, (data2.get('id'), True))
                        for data3 in self._cr.dictfetchall():
                            data_jawaban_temp = {
                                'id': data3.get('id'),
                                'title': data3.get('answer'),
                                'is_correct': data3.get('is_correct')
                            }
                            data_jawaban.append(data_jawaban_temp)

                            if (data3.get('is_correct')):
                                data_jawaban_is_correct_temp = {
                                    'id': data3.get('id'),
                                    'title': data3.get('answer'),
                                }
                                data_jawaban_is_correct.append(data_jawaban_is_correct_temp)
                        # untuk get list opsi jawaban dan jawaban yang benar, disesuaikan dengan list pertanyaan - end

                        # untuk get list pertanyaan - start
                        data_temp = {
                            'id': data2.get('id') or '',
                            'image': data2.get('image') or '',
                            'soal': data2.get('question') or '',
                            'jawaban': data_jawaban or [],
                            'correct': data_jawaban_is_correct or []
                        }
                        data_pertanyaan.append(data_temp)
                        # untuk get list pertanyaan - start

                    data_skema = {
                        'status': data.get('active') or '',
                        'data': data_pertanyaan or [],
                        'is_random_questions': data.get('is_random_questions') or '',
                        'is_random_answers': data.get('is_random_answers') or '',
                        'duration': data.get('duration') or ''
                    }

        if data_skema:
            return data_skema
        else:
            return 'no data found'

    @api.model
    def post_test_questions(self, data):
        data_create = []
        for r in data:
            hasil_uji = self.env['sis.test.hasil_uji_jawaban'].search([('hasil_uji', '=', r['hasil_uji']), ('soal', '=', r['soal'])])
            if not hasil_uji:
                data_temp = {
                    'hasil_uji': r['hasil_uji'] or False,
                    'soal': r['soal'] or False,
                    'jawaban': r['jawaban'] or False,
                    'correct': r['correct'] or False,
                    'active': r['active'] or False
                }
                self.env['sis.test.hasil_uji_jawaban'].create(data_temp)
                data_create.append(data_temp)

        return {'result': data_create}

    @api.model
    def get_intro(self, user_type, user_id):
        try:
            intro_data = []

            if user_type and user_id and user_type == 'asesi':
                today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
                kegiatan = self.env['sis.kegiatan.peserta'].search([
                    ('peserta', '=', user_id), ('metode_uji', '=', 'E-Test'), ('state', '=', 'attend')
                    , ('kegiatan.tanggal_uji', '=', today)
                ])

                if kegiatan:
                    for k in kegiatan:
                        total_questions = duration = 0
                        ketentuan = youtubeUrl = ''
                        bank_soal = self.env['sis.bs.skema_uji'].search([
                            ('skema_sertifikasi', '=', k.skema_sertifikasi_id)
                        ], order='id desc', limit=1)
                        if bank_soal:
                            for bs in bank_soal:
                                total_questions = bs.total_questions_displayed
                                duration = bs.duration*60
                                ketentuan = bs.ketentuan

                        base_url = self.env['ir.config_parameter'].sudo().get_param('web.base.url')
                        photoUrl = base_url + '/web/content/sis.kontak.partner/' + str(k.peserta.id) + '/image'
                        intro_data = {
                            'id': k.peserta.id or '',
                            'name': k.peserta.name or '',
                            'nia': k.peserta.nia or '',
                            'nik': k.peserta.nik or '',
                            'photoUrl': photoUrl or '',
                            'date': k.kegiatan.tanggal_uji or '',
                            'status': k.state,
                            'asesor1': {
                                'id': k.sesi.asesor_1.id or '',
                                'name': k.sesi.asesor_1.name or ''
                            },
                            'asesor2': {
                                'id': k.sesi.asesor_2.id or '',
                                'name': k.sesi.asesor_2.name or ''
                            },
                            'asesi': {
                                'id': k.peserta.id or '',
                                'name': k.peserta.name or ''
                            },
                            'activity': {
                                'id': k.kegiatan.id or '',
                                'name': k.kegiatan.name or ''
                            },
                            'schema': {
                                'id': k.skema_sertifikasi_id or '',
                                'name': k.bidang_uji_level or ''
                            },
                            'session': {
                                'id': k.sesi.id or '',
                                'name': k.sesi.name or '',
                                'start_time': k.sesi.waktu_uji_mulai or '',
                                'end_time': k.sesi.waktu_uji_akhir or '',
                                'time_zone': k.kegiatan.tuk.zona_waktu or ''
                            },
                            'institution': {
                                'id': k.peserta.institusi.id or '',
                                'name': k.peserta.institusi.name or ''
                            },
                            'place': {
                                'id': k.kegiatan.tuk.id or '',
                                'name': k.kegiatan.tuk.name or ''
                            },
                            'totalQuestions': total_questions,
                            'duration':int(duration),
                            'terms': ketentuan,
                            'youtubeUrl': youtubeUrl
                        }

                if intro_data:
                    return self._general_return(200, 'success', intro_data)
                else:
                    return self._general_return(200, 'Data tidak ditemukan.')
            else:
                return self._general_return(400, 'Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def submit_etest(self, user_type, user_id, kegiatan, skema, sesi, data):
        try:
            if kegiatan and skema and sesi and data:
                total_correct = score = 0
                hasil_uji_id = 1
                is_competent = False
                total_question = len(data)
                for d in data:
                    skema_uji = self.env['sis.bs.skema_uji'].search([('skema_sertifikasi', '=', skema)])
                    if skema_uji:
                        for su in skema_uji:
                            skema_uji_id = su.id

                    question_id = d['questionId']
                    answer_id = d['answerId']
                    sql2 = '''
                        select p.id FROM sis_bs_pertanyaan p
                        LEFT JOIN sis_bs_opsi_jawaban j ON p.id = j.pertanyaan 
                        WHERE skema_uji = %s AND j.is_correct = %s AND p.id = %s AND j.id = %s
                    '''
                    self._cr.execute(sql2, (skema_uji_id, True, question_id, answer_id))
                    for test in self._cr.dictfetchall():
                        total_correct = total_correct + 1

                    score = (float(total_correct) / float(total_question)) * 100

                total_wrong = total_question - total_correct
                kegiatan = self.env['sis.kegiatan.peserta'].search([
                    ('kegiatan', '=', kegiatan), ('sesi', '=', sesi), ('peserta', '=', user_id)
                ])

                for k in kegiatan:
                    # create hasil uji
                    data_temp = {
                        'score': score or 0,
                        'total_correct': total_correct or 0,
                        'total_wrong': total_wrong or 0,
                        'start_time': k.sesi.waktu_uji_mulai or '',
                        'end_time': k.sesi.waktu_uji_akhir or '',
                        #'state': k.state,
                        'is_approved': False,
                        'peserta_uji': k.peserta.id or '',
                        'asesor1': k.sesi.asesor_1.id or '',
                        'asesor2': k.sesi.asesor_2.id or '',
                        'kegiatan': k.kegiatan.id or '',
                        'skema_uji': skema_uji_id or '',
                        'skema_sertifikasi': skema or ''
                    }
                    hasil_uji_id = self.env['sis.test.hasil_uji'].create(data_temp)

                # if hasil_uji_id.state == 'competent':
                #     try:
                #         self.generate_sertifikat(hasil_uji_id, user_id)
                #     except Exception as e:
                #         pass

                data_submit = {
                    'id': hasil_uji_id,
                    'score': score,
                    'isCompetent': is_competent
                }

                return self._general_return(200, 'success', data_submit)
            else:
                return self._general_return(400, 'Terdapat kesalahan pada data yang dibutuhkan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def get_certificate_detail(self, user, user_type, params=None, pagination=None):
        #params is hash value from FE
        try:
            sertifikat = self.env['sis.test.sertifikat'].sudo().search([('hash','=',params)], limit=1)
            url_temp = self.env['ir.config_parameter'].sudo().get_param('sis_test.default_qr_code_url')
            url = string.replace(url_temp, 'hash_value', params)
            if sertifikat:
                is_expired = False
                is_expired_soon = False
                if sertifikat.state == 'expired':
                    is_expired = True
                if sertifikat.jenis_sertifikat != 'gelar_profesi':
                    if datetime.strptime(sertifikat.kadaluarsa, "%Y-%m-%d") > datetime.now() - relativedelta(months=1):
                        is_expired_soon = True
                data = {
                    "id": sertifikat.id or '',
                    "participant": {
                        "id": sertifikat.peserta_uji.id or '',
                        "name": sertifikat.peserta_uji.name or ''
                    },
                    "expiredDate": sertifikat.kadaluarsa or '',
                    "bnspNumber": sertifikat.no_blanko or 0,
                    "activityType": {
                        "id": 1,
                        "name": sertifikat.jenis_sertifikat or ''
                    },
                    "fieldCode": sertifikat.kode_lap_usaha or '',
                    "certificateType": sertifikat.jenis_sertifikat or '',
                    "certificateNumber": sertifikat.code or '',
                    "certificationDate": sertifikat.waktu_ujian or '',
                    "certificateRegistrationNumber": sertifikat.no_reg_sertifikat or '',
                    "schema": {
                        "id": sertifikat.skema_sertifikasi.id or '',
                        "name": sertifikat.skema_sertifikasi.name or ''
                    },
                    "kkniQualification": sertifikat.kode_kkni or '',
                    "testField": {
                        "id": sertifikat.skema_sertifikasi.bidang_uji.id or '',
                        "name": sertifikat.skema_sertifikasi.bidang_uji.name or ''
                    },
                    "publishedDate": sertifikat.tanggal_sk or '',
                    "paymentType": "pribadi",
                    "price": 0,
                    "isExpiredSoon": is_expired or '',
                    "isExpired": is_expired or '',
                    "qrCode": sertifikat.qr_code or '',
                    "url": url or '',
                    "jobCode": sertifikat.skema_sertifikasi.code_field or '',
                    "blankoNumber": sertifikat.no_blanko or ''
                }
                return self._general_return(200, 'success', data)
            else:
                return self._general_return(400, 'Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(400, str(err))

    @api.model
    def get_certificate_list(self, user_type, user_id, params=None, pagination=None):
        try:
            data_sertifikat = []
            filters_data = {}
            setifikat_count = 0
            query_filter = query_sort = ''
            sort_type = 'ASC'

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

                # for search filter and sort
                if params:
                    if 'startDate' in params:
                        query_filter = query_filter + " AND sts.tanggal_sk >= '" + str(params['startDate']) + "'"
                        filters_data['startDate'] = params['startDate']

                    if 'endDate' in params:
                        query_filter = query_filter + " AND sts.tanggal_sk <= '" + str(params['endDate']) + "'"
                        filters_data['endDate'] = params['endDate']

                    if 'searchBy' in params and 'searchQuery' in params:
                        search_by = params['searchBy']
                        if search_by == 'schemaName':
                            search_by = 'sms.name'
                        if search_by == 'certificateNumber':
                            search_by = 'sts.code'
                        query_filter = query_filter + " AND " + str(search_by) + " LIKE '%" + str(params['searchQuery']) + "%'"
                        filters_data['searchBy'] = search_by
                        filters_data['searchQuery'] = params['searchQuery']

                    if 'sortType' in params:
                        sort_type = params['sortType']

                    if 'sortBy' in params:
                        sort_by = params['sortBy']
                        if sort_by == 'publishedDate':
                            sort_by = 'sts.tanggal_sk'
                        if sort_by == 'expiredDate':
                            sort_by = 'sts.kadaluarsa'
                        if sort_by == 'isExpired':
                            sort_by = 'sts.state'
                        if sort_by == 'certificateNumber':
                            sort_by = 'sts.code'
                        if sort_by == 'schemaName':
                            sort_by = 'sms.name'
                        query_sort = " ORDER BY " + str(sort_by) + " " + sort_type
                        filters_data['sortBy'] = sort_by
                        filters_data['sortType'] = sort_type

                query_user = " AND sts.peserta_uji = " + str(user_id)

                # FOR PAGINATION
                sql_count = '''SELECT COUNT(*) as total
                        FROM sis_test_sertifikat sts
                        LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = sts.skema_sertifikasi
                        LEFT JOIN sis_kontak_partner skp ON skp.id = sts.peserta_uji
                        WHERE sts.state NOT IN ('cancelled')
                    ''' + query_filter + query_user
                self._cr.execute(sql_count)
                for data_count in self._cr.dictfetchall():
                    setifikat_count = data_count.get('total')

                total_data = setifikat_count
                total_page = math.ceil(float(total_data) / float(limit))

                pagination_data = {
                    'page': int(page),
                    'perPage': int(per_page),
                    'totalPage': int(total_page),
                    'totalData': int(total_data)
                }

                # GET THE DATA
                sql = '''SELECT sts.id as id, sts.code as certificate_number, sts.skema_sertifikasi as schema_id, 
                        sms.name as schema_name, sts.tanggal_sk as published_date, sts.kadaluarsa as expired_date, sts.state as state,
                        sts.hash as hash, sts.bidang_uji as bidang_uji_id, smb.name as bidang_uji_name
                        FROM sis_test_sertifikat sts
                        LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = sts.skema_sertifikasi
                        LEFT JOIN sis_md_bidang_uji smb ON smb.id = sts.bidang_uji
                        LEFT JOIN sis_kontak_partner skp ON skp.id = sts.peserta_uji
                        WHERE sts.state NOT IN ('cancelled') 
                    ''' + query_filter + query_user + query_sort + query_paging
                self._cr.execute(sql)
                for data in self._cr.dictfetchall():
                    is_expired = False
                    is_expired_soon = False
                    if data.get('state') == 'expired':
                        is_expired = True
                    if data.get('jenis_sertifikat') != 'gelar_profesi':
                        if data.get('expired_date') is not None:
                            if datetime.strptime(data.get('expired_date'), "%Y-%m-%d") > datetime.now() - relativedelta(months=1):
                                is_expired_soon = True

                    data_sertifikat_temp = {
                        "id": data.get('id'),
                        "certificateNumber": data.get('certificate_number') or False,
                        "schema": {
                            "id": data.get('schema_id') or False,
                            "name": data.get('schema_name') or False
                        },
                        "competencies": {
                            "id": data.get('bidang_uji_id') or False,
                            "name": data.get('bidang_uji_name') or False
                        },
                        "publishedDate": data.get('published_date') or False,
                        "expiredDate": data.get('expired_date') or False,
                        "isExpiredSoon": is_expired_soon or False,
                        "isExpired": is_expired or False,
                        "hash": data.get('hash') or False,
                    }
                    data_sertifikat.append(data_sertifikat_temp)

                meta = {
                    'pagination': pagination_data,
                    'filters_data': filters_data
                }
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

            if data_sertifikat:
                return self._general_return(200, 'success', data_sertifikat, meta)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    def _is_asesor_or_asesi(self, user_type):
        # pic is not needed in current e-assessment flow
        if user_type == 'asesor' or user_type == 'asesi':
            return ''
        return self._general_return(400, 'RPC:Terdapat kesalahan pada tipe user Anda.')

    def _general_return(self, code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }

    def generate_sertifikat(self, hasil_uji_id, user_id):
        # pertama generate sertifikat
        self.create_sertifikat(hasil_uji_id, user_id, 'kompetensi')
        all_gelar_profesi = self.env['sis.md.gelar_profesi.code'].sudo().search([('active','=',True)])

        for gelar_profesi in all_gelar_profesi:
            if not gelar_profesi.term:
                continue
            bu = []
            used_sert = []
            create_sert_gp = True
            for term in gelar_profesi.term:
                bu.append(term.bidang_uji.id)
                sertificate = self.env['sis.test.sertifikat'].sudo().search(
                    [
                        ('peserta_uji', '=', user_id),
                        ('skema_sertifikasi', '=', term.id),
                        ('active', '=', True)
                    ], limit=1
                )
                if sertificate:
                    used_sert.append(sertificate.ids)
                else:
                    create_sert_gp = False
                    used_sert=[]
                    break
            if gelar_profesi.additional_term and used_sert != []:
                skema_sertifikasi = self.env['sis.md.skema_sertifikasi'].sudo().search([('bidang_uji', 'not in', bu)])
                sertificate = self.env['sis.test.sertifikat'].sudo().search(
                    [
                        ('peserta_uji', '=', user_id),
                        ('skema_sertifikasi', 'in', skema_sertifikasi.ids),
                        ('active', '=', True),
                        ('jenis_sertifikat', '!=', 'gelar_profesi'),
                        ('state', 'in', ['draft','released'])
                    ], order='id desc'
                )
                if gelar_profesi.additional_term == 'one_certificate':
                    if len(sertificate.ids) >= 1:
                        used_sert.append(sertificate.ids[0])
                    else:
                        create_sert_gp = False
                elif gelar_profesi.additional_term == 'two_certificate':
                    if len(sertificate.ids) >= 2:
                        used_sert.append(sertificate.ids[0:1])
                    else:
                        create_sert_gp = False
                else:
                    if len(sertificate.ids) >= 3:
                        used_sert.append(sertificate.ids[0:2])
                    else:
                        create_sert_gp = False

            if create_sert_gp:
                sertificate = self.env['sis.test.sertifikat'].sudo().search([('id', 'in', used_sert)])
                sgp_id = self.create_sertifikat(hasil_uji_id, user_id, 'gelar_profesi', gelar_profesi.title)
                if sgp_id:
                    for each in sertificate:
                        each.write({'gelar_profesi': [(4, sgp_id)]})

    def create_sertifikat(self, hasil_uji_id, user_id, jenis_sertifikat, title=None):
        user = self.env['sis.kontak.partner'].sudo().browse(user_id)
        masa_berlaku = self.env['sis.md.masa_berlaku_sertifikat'].sudo().search([('id_schema','=',hasil_uji_id.skema_sertifikasi.id),('tipe_asesi','=',user.tipe_asesi.id)])

        tahun_datetime = datetime.strptime(hasil_uji_id.kegiatan.tanggal_uji, "%Y-%m-%d %H:%M:%S")
        tahun = tahun_datetime.strftime("%Y")
        tanggal_uji_akhir = datetime.strptime(hasil_uji_id.end_time, "%Y-%m-%d %H:%M:%S")
        tanggal_kadaluarsa_datetime = tanggal_uji_akhir + relativedelta(years=masa_berlaku.expiry)
        tanggal_kadaluarsa = tanggal_kadaluarsa_datetime.strftime("%Y-%m-%d %H:%M:%S")
        tahun_ujian = datetime.strptime(hasil_uji_id.start_time, "%Y-%m-%d %H:%M:%S").strftime("%Y")
        if jenis_sertifikat == 'kompetensi':
            seq_sert = self.env['sis.test.sertifikat_sequence'].search(
                [('jenis_sertifikat', '=', jenis_sertifikat), ('tahun', '=', tanggal_uji_akhir.strftime("%Y"))],
                limit=1)
            str_no_urut = str(seq_sert.no_urut)
            no_urut = str_no_urut.zfill(7)
            data_temp = {
                'code': '64120 ' + hasil_uji_id.skema_sertifikasi.code_field + ' ' + hasil_uji_id.skema_sertifikasi.kualifikasi_kkni.code + ' ' +no_urut+' ' + str(tahun),
                'jenis_sertifikat': jenis_sertifikat,
                'category': user.category,
                'peserta_uji': user.id,
                'kode_lap_usaha': '64120',
                'waktu_ujian': hasil_uji_id.start_time,
                'skema_sertifikasi': hasil_uji_id.skema_sertifikasi.id,
                'kode_kkni': hasil_uji_id.skema_sertifikasi.kualifikasi_kkni.code,
                'kode_bid_pekerjaan': hasil_uji_id.skema_sertifikasi.code_field,
                'kadaluarsa': tanggal_kadaluarsa,
                'tanggal_sk': hasil_uji_id.end_time,
                'no_urut': no_urut,
                'hasil_uji': hasil_uji_id.id,
                'tahun_ujian': tahun_ujian
            }
            is_had_sertifikat = self.env['sis.test.sertifikat'].sudo().search(
                [
                    ('jenis_sertifikat', '=', jenis_sertifikat),
                    ('peserta_uji', '=', user.id),
                    ('skema_sertifikasi', '=', hasil_uji_id.skema_sertifikasi.id),
                    ('state','in',['draft','released'])
                ]
            )
        else:
            seq_sert = self.env['sis.test.sertifikat_sequence'].search(
                [('jenis_sertifikat', '=', 'gelar_profesi'), ('tahun', '=', tanggal_uji_akhir.strftime("%Y"))],
                limit=1)
            str_no_urut = str(seq_sert.no_urut)
            no_urut = str_no_urut.zfill(7)
            data_temp = {
                'code': no_urut,
                'jenis_sertifikat': jenis_sertifikat,
                'category': user.category,
                'peserta_uji': user.id,
                'kode_lap_usaha': '64120',
                'kode_bid_pekerjaan': '-',
                'title': title,
                'waktu_ujian': hasil_uji_id.start_time,
                'tanggal_sk': hasil_uji_id.end_time,
                'no_urut': no_urut,
                'tahun_ujian': tahun_ujian
            }
            is_had_sertifikat = self.env['sis.test.sertifikat'].sudo().search(
                [
                    ('jenis_sertifikat', '=', jenis_sertifikat),
                    ('peserta_uji', '=', user.id),
                    ('title', '=', title),
                    ('state', 'in', ['draft', 'released'])
                ]
            )

        if not is_had_sertifikat:
            sertifikat = self.env['sis.test.sertifikat'].create(data_temp)
            sertifikat.generate_hash()
            sertifikat.generate_qr_code()
            seq_sert.no_urut += 1
            return sertifikat.id
        else:
            return False

    def test_generate_sertificate(self, hu_id, u_id):
        hasil_uji_id = self.env['sis.test.hasil_uji'].browse(hu_id)
        user_id = u_id

        self.generate_sertifikat(hasil_uji_id, user_id)

    @api.model
    def get_transkrip_nilai(self, user_type, user_id, params=None, pagination=None):
        try:
            hasil_uji = self.env['sis.test.hasil_uji'].sudo().search([('hash','=',params)])
            if hasil_uji:
                hasil_uji_id = hasil_uji.id
            else:
                hasil_uji_id = params

            transkrip = self.env['sis.test.transkrip_nilai'].sudo().search([('hasil_uji', '=', hasil_uji_id)], limit=1)

            if transkrip:

                dict_transkrip_unit_kompetensi = transkrip.detail_hasil_uji_kompetensi
                detail_transkrip_unit_kompetensi = []
                for dict in dict_transkrip_unit_kompetensi:
                    params = {
                        #'kodeUnitKompetensi': dict.code_unit_kompetensi or '',
                        'name': dict.unit_kompetensi.title or '',
                        'score': dict.score or 0,
                        'predicate_score': dict.grade or ''
                    }
                    detail_transkrip_unit_kompetensi.append(params)

                dict_transkrip_jenis_soal = transkrip.detail_hasil_jenis_soal
                detail_transkrip_jenis_soal = []
                for dict in dict_transkrip_jenis_soal:
                    params = {
                        'namaJenisSoal': dict.jenis_soal.name or '',
                        'score': dict.score or 0,
                        'grade': dict.grade or ''
                    }
                    detail_transkrip_jenis_soal.append(params)

                url_temp = self.env['ir.config_parameter'].sudo().get_param('sis_test.hasil_uji_endpoint')
                url = string.replace(url_temp, 'hash_value', transkrip.hasil_uji.hash)

                res_params = {
                    'id': transkrip.hasil_uji.id,
                    'hash': transkrip.hasil_uji.hash or '',
                    'charterUrl': url + '/piagam',
                    'transcriptUrl': url + '/transkrip',
                    'participant':{
                        'id': transkrip.hasil_uji.peserta_uji.id or 0,
                        'name': transkrip.hasil_uji.peserta_uji.name or '',
                        'nia': transkrip.hasil_uji.peserta_uji.nia or 0
                    },
                    'predicate':{
                        'score': transkrip.overall_score or 0,
                        'predikat': transkrip.predikat or '',
                    },
                    'schema': {
                        'id': transkrip.hasil_uji.skema_sertifikasi.id or 0,
                        'name': transkrip.hasil_uji.skema_sertifikasi.name or ''
                    },
                    'publishedDate': (datetime.strptime(transkrip.hasil_uji.create_date,"%Y-%m-%d %H:%M:%S") + timedelta(hours=7)).strftime("%Y-%m-%d"),
                    'signatures':[
                        {
                            'name': self.env['ir.config_parameter'].sudo().get_param('sis_test.piagam_signature1_nama') or '',
                            'title': self.env['ir.config_parameter'].sudo().get_param('sis_test.piagam_signature1_jabatan') or '',
                        },
                        {
                            'name': self.env['ir.config_parameter'].sudo().get_param('sis_test.piagam_signature2_nama') or '',
                            'title': self.env['ir.config_parameter'].sudo().get_param('sis_test.piagam_signature2_jabatan') or '',
                        },
                    ],
                    'transcripts': detail_transkrip_unit_kompetensi or {},
                    #'detailTranskripJenisSoal': detail_transkrip_jenis_soal or {}
                    'qrcode': transkrip.hasil_uji.qr_code or ''

                }
                return self._general_return(200, 'success', res_params)
            else:
                return self._general_return(400, 'RPC:ID atau hash tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))
