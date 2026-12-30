# -*- coding: utf-8 -*-

from odoo import models, fields, api

class BankSoalApi(models.Model):
    _name = 'sis.bs.api'
    _description = 'SIS Bank Soal API'

    @api.model
    def get_data_skema_uji(self, skema_sertifikasi, active):
        data_skema = []
        data_pertanyaan = []

        if skema_sertifikasi:
            sql = "select * FROM sis_bs_skema_uji WHERE skema_sertifikasi = %s and active = %s and state='approved' and is_had_komposisi is TRUE LIMIT 1 "
            self._cr.execute(sql, (skema_sertifikasi, active))
            soal = []
            for data in self._cr.dictfetchall():
                skema_uji = self.env['sis.bs.skema_uji'].browse(data.get('id'))
                skema_uji_id = data.get('id') or ''
                for each in skema_uji.komposisi_aktif:
                    if not each.unit_kompetensi:
                        unit_kompetensi_clause = "AND unit_kompetensi is NULL"
                    else:
                        unit_kompetensi_clause = "AND unit_kompetensi = %s "%(each.unit_kompetensi.id)

                    sql2 = ''' SELECT * FROM sis_bs_pertanyaan 
                                WHERE skema_uji = %s 
                                 %s
                                 AND jenis_soal = %s 
                                 AND active = %s 
                                 LIMIT %s ''' % (skema_uji_id, unit_kompetensi_clause, each.jenis_soal.id, True, each.jumlah_soal)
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

                if len(soal) != skema_uji.total_questions_displayed:
                    return 'data not match : jumlah soal tidak sama dengan jumlah soal per sesi'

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


