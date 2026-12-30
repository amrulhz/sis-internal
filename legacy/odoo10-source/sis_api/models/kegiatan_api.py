# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from dateutil.relativedelta import relativedelta
import math
import logging
import string
_logger = logging.getLogger(__name__)

class KegiatanApi(models.Model):
    _name = 'sis.kegiatan.api'
    _description = 'SIS Kegiatan API'

    @api.model
    def cancel_peserta(self, user_type, user_id, sesi_id=None, form=[]):
        try:
            asesi = self.env['sis.kegiatan.peserta'].search([('sesi', '=', sesi_id), ('peserta', '=', user_id)])
            if not asesi:
                return self._general_return(400, 'RPC:Peserta tidak terdaftar di Sesi ini.')
            else:
                for a in asesi:
                    # gugurkan peserta, update peserta kegiatan
                    a.write({'state': 'cancelled'})
                    a.write({'is_taken': True})
                    a.write({'is_being_taken': False})

                    # gugurkan hasil uji jika sudah terbentuk (update menjadi gugur)
                    kegiatan_id = a.kegiatan.id
                    skema_id = a.skema.id
                    hasil_uji = self.env['sis.test.hasil_uji'].search([
                        ('kegiatan', '=', kegiatan_id), ('peserta_uji', '=', user_id), ('skema_sertifikasi', '=', skema_id)
                    ])
                    if hasil_uji:
                        for hu in hasil_uji:
                            hu.write({'state': 'abort'})
                    else:
                        # create hasil uji
                        self._create_hasil_uji(user_id, kegiatan_id, skema_id, 0.3, form)

                    # clear hasil uji temp
                    self.env['sis.test.hasil_uji_temp'].search([('schema', '=', skema_id), ('user_id', '=', user_id)]).unlink()

                    # insert log
                    self._cancel_reschedule_log(user_id, sesi_id, False)

            return self._general_return(200, 'Success')
        except Exception as err:
           return self._general_return(500, str(err))

    @api.model
    def reschedule_peserta(self, user_type, user_id, kegiatan_id=None, old_sesi_id=None, new_sesi_id=None, is_schedule=True):
        try:
            new_activity_date = old_activity_date = ''
            old_sesi_id = int(old_sesi_id)
            new_sesi_id = int(new_sesi_id)
            asesi = self.env['sis.kegiatan.peserta'].search([
                ('kegiatan', '=', kegiatan_id), ('sesi', '=', old_sesi_id), ('peserta', '=', user_id)
            ])

            if old_sesi_id == new_sesi_id:
                return self._general_return(400, 'RPC:Harap pilih sesi yang berbeda dengan sesi saat ini')

            if not asesi:
                return self._general_return(400, 'RPC:Peserta tidak terdaftar di Kegiatan / Sesi ini.')
            else:
                for a in asesi:
                    skema_id = a.skema.id
                    skema_name = a.skema.name
                    new_sesi = self.env['sis.kegiatan.sesi'].search([('id', '=', new_sesi_id)])
                    if not new_sesi and is_schedule is True:
                        return self._general_return(400, 'RPC:Sesi dengan ID ['+ str(new_sesi_id) +'] tidak terdaftar di system.')
                    else:
                        old_sesi = self.env['sis.kegiatan.sesi'].search([('id', '=', old_sesi_id)])
                        for os in old_sesi:
                            old_activity_date = datetime.strptime(os.kegiatan.tanggal_uji, '%Y-%m-%d 00:00:00')

                        if is_schedule is True:
                            for ns in new_sesi:
                                new_kegiatan_id = ns.kegiatan.id
                                new_activity_date = datetime.strptime(ns.kegiatan.tanggal_uji, '%Y-%m-%d 00:00:00')

                                if old_activity_date > new_activity_date:
                                    return self._general_return(400, 'RPC:Sesi yang dipilih telah selesai atau sedang berjalan')

                                skema_kegiatan = self.env['sis.kegiatan.skema_sertifikasi'].search([
                                    ('kegiatan', '=', new_kegiatan_id), ('sesi', '=', new_sesi_id), ('skema_sertifikasi', '=', skema_id)
                                ])
                                if not skema_kegiatan:
                                    return self._general_return(400, 'RPC:Skema Sertifikasi [' + str(skema_name) + '] tidak terdaftar di Kegiatan / Sesi baru.')

                            if (new_activity_date == old_activity_date):
                                peserta_state = 'attend'
                            else:
                                peserta_state = 'registered'

                            for sk in skema_kegiatan:
                                print('tambah peserta kegiatan')
                                # tambah peserta kegiatan
                                data_temp = {
                                    'peserta': user_id or '',
                                    'kegiatan': new_kegiatan_id or '',
                                    'sesi': new_sesi_id or '',
                                    'state': peserta_state or '',
                                    'skema_sertifikasi': sk.id or '',
                                    'skema': skema_id or '',
                                    'is_fast_track': a.is_fast_track or '',
                                    'asesor_1': a.asesor_1.id or '',
                                    'asesor_2': a.asesor_2.id or '',
                                    'tipe_pembayaran': a.tipe_pembayaran or '',
                                    'pic': a.pic.id or '',
                                    'approved_by': a.approved_by or '',
                                    'registered_by': a.registered_by.id or '',
                                    'pengawas': a.pengawas.id or ''
                                }
                                self.env['sis.kegiatan.peserta'].create(data_temp)

                                # clear hasil uji temp
                                self.env['sis.test.hasil_uji_temp'].search([('schema', '=', skema_id), ('user_id', '=', user_id)]).unlink()

                    # insert log
                    self._cancel_reschedule_log(user_id, old_sesi_id, new_sesi_id, 'reschedule')

                    # jika di reschedule ke kegiatan dengan tanggal sama, perlu hapus peserta
                    if (new_activity_date == old_activity_date):
                        # delete peserta kegiatan
                        # self.env['sis.kegiatan.peserta'].search([
                        #     ('kegiatan', '=', kegiatan_id), ('sesi', '=', old_sesi_id), ('peserta', '=', user_id)
                        # ]).unlink()

                        sql = "DELETE FROM sis_kegiatan_peserta WHERE kegiatan = %s and sesi = %s and peserta = %s"
                        self._cr.execute(sql, (kegiatan_id, old_sesi_id, user_id))

                        # cek hasil uji. hapus/archive jika sudah terbentuk
                        self.env['sis.test.hasil_uji'].search([
                            ('kegiatan', '=', kegiatan_id), ('peserta_uji', '=', user_id), ('skema_sertifikasi', '=', skema_id)
                        ]).unlink
                    else:
                        hasil_uji = self.env['sis.test.hasil_uji'].search([
                            ('kegiatan', '=', kegiatan_id), ('peserta_uji', '=', user_id), ('skema_sertifikasi', '=', skema_id)
                        ])
                        # score 0.5 means reschedule
                        if hasil_uji:
                            for hu in hasil_uji:
                                hu.write({'score': 0.5})
                        else:
                            # create hasil uji
                            self._create_hasil_uji(user_id, kegiatan_id, skema_id, 0.5)

                        # update status peserta kegiatan
                        if is_schedule is True:
                            a.write({'state': 'cancelled'})
                        else:
                            a.write({'state': 'registered'})

                    # cek hasil uji. hapus/archive jika sudah terbentuk
                    # self.env['sis.test.hasil_uji'].search([
                    #     ('kegiatan', '=', kegiatan_id), ('peserta_uji', '=', user_id), ('skema_sertifikasi', '=', skema_id)
                    # ]).unlink
                    # if hasil_uji:
                    #     for hu in hasil_uji:
                    #         hu.write({'active': False})
                    # return self._general_return(400, 'RPC:Hasil uji sudah terbentuk. Harap periksa kembali hasil uji di sistem sebelum melanjutkan.')

            return self._general_return(200, 'Success')
        except Exception as err:
            if is_schedule is True:
                self.env['sis.kegiatan.peserta'].search([('sesi', '=', new_sesi_id), ('peserta', '=', user_id)]).unlink()
            return self._general_return(500, str(err))

    def _create_hasil_uji(self, user_id, kegiatan_id, skema_id, score=0.3, form=[]):
        asesor_1 = asesor_2 = 0
        peserta = self.env['sis.kegiatan.peserta'].search([
            ('kegiatan', '=', kegiatan_id), ('skema', '=', skema_id), ('peserta', '=', user_id)
        ])
        for p in peserta:
            asesor_1 = p.asesor_1.id
            asesor_2 = p.asesor_2.id

        test_time = datetime.now()
        # create hasil uji
        data_temp = {
            'score': score,
            'total_correct': 0,
            'total_wrong': 0,
            'start_time': test_time,
            'end_time': test_time,
            'state': 'abort',
            'is_approved': False,
            'peserta_uji': user_id,
            'asesor1': asesor_1 or 0,
            'asesor2': asesor_2 or 0,
            'kegiatan': kegiatan_id,
            #'skema_uji': skema_id,
            'skema_sertifikasi': skema_id
        }
        hasil_uji = self.env['sis.test.hasil_uji'].create(data_temp)

        if form and hasil_uji and hasil_uji.id:
            for f in form:
                question_id = f['question']
                answer_id = f['answer']
                correct = f['correct'] or False
                jawaban_temp = {
                    'soal': question_id,
                    'jawaban': answer_id,
                    'correct': correct,
                    'hasil_uji': hasil_uji.id
                }
                self.env['sis.test.hasil_uji_jawaban'].create(jawaban_temp)

    def _cancel_reschedule_log(self, user_id, old_sesi_id, new_sesi_id, status='cancel'):
        kegiatan_old = kegiatan_new = skema_id = 0
        hasil_uji_id = total_wrong = total_correct = score = 0
        hasil_uji_state = 'not_competent'
        pengawas_old = 0

        if old_sesi_id:
            # kegiatan old
            peserta_old = self.env['sis.kegiatan.peserta'].search([('sesi', '=', old_sesi_id)])
            for pold in peserta_old:
                kegiatan_old = pold.kegiatan.id
                skema_id = pold.skema.id

        if new_sesi_id > 0:
            # kegiatan new
            peserta_new = self.env['sis.kegiatan.peserta'].search([
                ('sesi', '=', new_sesi_id), ('peserta', '=', user_id)
            ])
            for pnew in peserta_new:
                kegiatan_new = pnew.kegiatan.id

        # hasil uji
        hasil_uji = self.env['sis.test.hasil_uji'].search([
            ('kegiatan', '=', kegiatan_old), ('peserta_uji', '=', user_id), ('skema_sertifikasi', '=', skema_id)
        ])
        for hu in hasil_uji:
            hasil_uji_id = hu.id
            score = hu.score
            total_correct = hu.total_correct
            total_wrong = hu.total_wrong
            hasil_uji_state = hu.state

        data_temp = {
            'peserta': user_id,
            'kegiatan_old': kegiatan_old or 0,
            'kegiatan_new': kegiatan_new or 0,
            'sesi_old': old_sesi_id or 0,
            'sesi_new': new_sesi_id or 0,
            'skema_sertifikasi': skema_id or 0,
            'type': status,
            'hasil_uji': hasil_uji_id
            #'score': score,
            #'total_correct': total_correct,
            #'total_wrong': total_wrong,
            #'state': hasil_uji_state,
        }
        self.env['sis.kegiatan.cancel_log'].create(data_temp)

    def _is_asesor_or_asesi(self, user_type):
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
