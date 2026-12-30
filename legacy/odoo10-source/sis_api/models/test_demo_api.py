# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
import json

class DemoTestApi(models.Model):
    _name = 'sis.demo.test.api'
    _description = 'SIS Demo Test API'

    def _get_demo_ids(self):
        json_raw = self.sudo().env['ir.config_parameter'].get_param('demo_ids')
        json_var = json.loads(json_raw)
        return json_var

    @api.model
    def get_data_skema_uji(self):
        data_skema = []
        data_pertanyaan = []

        demo_ids = self._get_demo_ids()
        skema_sertifikasi_id = demo_ids['skema_sertifikasi']
        sql = "select * FROM sis_bs_skema_uji WHERE skema_sertifikasi = %s and active = %s LIMIT 1"
        self._cr.execute(sql, (skema_sertifikasi_id, True))
        for data in self._cr.dictfetchall():
            skema_uji = data.get('id') or ''
            sql2 = '''select * FROM sis_bs_pertanyaan WHERE skema_uji = %s AND active = %s LIMIT 5'''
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
    def get_intro(self):
        try:
            intro_data = []
            demo_ids = self._get_demo_ids()
            kegiatan_peserta_id = demo_ids['kegiatan_peserta']

            kegiatan = self.env['sis.kegiatan.peserta'].search([('id', '=', kegiatan_peserta_id)], order='id desc', limit=1)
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
                        'duration': int(duration),
                        'terms': ketentuan,
                        'youtubeUrl': youtubeUrl
                    }

            if intro_data:
                return self._general_return(200, 'success', intro_data)
            else:
                return self._general_return(200, 'Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(500, str(err))

    @api.model
    def submit_etest(self, data):
        try:
            if data:
                demo_ids = self._get_demo_ids()
                skema_sertifikasi_id = demo_ids['skema_sertifikasi']

                total_correct = 1
                score = 0
                hasil_uji_id = 1
                is_competent = False

                total_question = len(data)
                for d in data:
                    skema_uji = self.env['sis.bs.skema_uji'].search([('skema_sertifikasi', '=', skema_sertifikasi_id)])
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

                if score >= 66:
                    is_competent = True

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

    def _general_return(self, code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }

