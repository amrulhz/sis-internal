# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from dateutil.relativedelta import relativedelta
from odoo.tools import DEFAULT_SERVER_DATETIME_FORMAT as DATETIME_FORMAT
import math
from collections import defaultdict
from pprint import pprint
import logging
_logger = logging.getLogger(__name__)

class SurveilanApi(models.Model):
    _name = 'sis.surveilan.api'
    _description = 'SIS Surveilan API'

    # TESTED
    @api.model
    def add_surveilan(self, user_type, user_id, params=None):
        #try:
        if params and user_id:
            if ('competencyId' in params) and ('schemaId' in params):
                certificate, certificate_id, biaya_uji = False, False, 500000
                peserta = self.env['sis.kontak.partner'].search([('id', '=', user_id)])
                if not peserta.id:
                    return self._general_return(400, "Peserta Tidak Ditemukan")

                if ('certificateNumber' in params):
                    certificate_no = params['certificateNumber']
                    certificate = self.env['sis.test.sertifikat'].search([('code', '=', certificate_no)])
                    if not certificate:
                        #return self._general_return(400, "Sertifikat Tidak Ditemukan")
                        # sertifikat peserta di luar sistem lspp. create sertifikat otomatis untuk peserta terkait
                        certificate_id = self._surveilan_create_sertifikat(certificate_no, params['schemaId'], user_id, 'kompetensi', params['blankoNumber'], params['publishedDate'], params['expiredDate'])
                        certificate = self.env['sis.test.sertifikat'].search([('id', '=', certificate_id)])
                    else:
                        certificate_id = certificate.id
                        if certificate.surveilan:
                            if certificate.surveilan.state != 'cancelled':
                                return self._general_return(400, "Sertifikat Sudah Tersambung dengan Proses Surveilan Aktif")
                # else:
                #     # sertifikat peserta di luar sistem lspp. create sertifikat otomatis untuk peserta terkait
                #     certificate_id = self._surveilan_create_sertifikat(params['schemaId'], user_id, 'kompetensi')
                #     certificate = self.env['sis.test.sertifikat'].search([('id', '=', certificate_id)])

                    #biaya_uji = certificate = self.env['sis.md.skema_sertifikasi'].search([('code', '=', certificate_no)])
                    skema_sertifikasi_data = self.env['sis.md.biaya_uji'].sudo().search([
                        ('id_schema', '=', params['schemaId']), ('metode_uji.code', '=', 'SUL'), ('tipe_asesi.code', '=', 'PB')
                    ])
                    if skema_sertifikasi_data:
                        biaya_uji = skema_sertifikasi_data.price

                    vals = {
                        'state': 'draft',
                        'peserta': peserta.id,
                        'active': True,
                        'sertifikat': certificate_id or False,
                        'tanggal_permohonan': datetime.now(),
                        'skema_sertifikasi': params['schemaId'],
                        'bidang_uji': params['competencyId'],
                        'certificate_file': params['certificateFile'] or '',
                        'certificate_publisher': params['publisher'] or '',
                        'is_personal_info_completed': 1,
                        'surveilan_test_price': biaya_uji or 500000 # temporary hardcode
                    }

                    surveilan = self.env['sis.esurveilan'].create(vals)
                    certificate.surveilan = surveilan.id

                    result = {'id': surveilan.id}
                    return self._general_return(200, 'Surveilance berhasil di add', result)
                else:
                    return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan. Nomor sertifikat tidak valid')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        #except Exception as err:
        #    return self._general_return(400, str(err))

    #TESTED
    @api.model
    def get_surveilan_list(self, user_type, user_id, params=None, pagination=None):
        #try:
        if user_type and user_id:
            invalid_user_type = self._is_asesor_or_asesi(user_type)
            if invalid_user_type:
                return invalid_user_type

            if params and ('isHistory' in params) and params['isHistory']:
                return self._get_surveilan_list(user_id, params, pagination)
            else:
                return self._get_certificate_list(user_id, params, pagination)
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan. Asesi / Asesor tidak sesuai')
        # except Exception as err:
        #     return self._general_return(400, str(err))

    #TESTED
    @api.model
    def get_surveilan_detail(self, user_type, user, id=None):
        #try:
        if id:
            isApplicationFormCompleted = isPaymentCompleted = isSelfAssessmentCompleted = False
            supportingEvidence = data = []
            surveilan = self.env['sis.esurveilan'].sudo().browse(id)
            if surveilan:
                address = ""
                if surveilan.peserta.street:
                    address += surveilan.peserta.street + ' '

                if surveilan.peserta.street2:
                    address += surveilan.peserta.street2 + ' '

                if surveilan.peserta.city:
                    address += surveilan.peserta.city.name + ' '

                if surveilan.peserta.zip:
                    address += surveilan.peserta.zip + ' '

                if surveilan.peserta.country:
                    address += surveilan.peserta.country.name

                pembayaran = self.env['sis.esurveilan.pembayaran'].search([('esurveilan_id', '=', surveilan.id)], order='id desc', limit=1)

                if surveilan.state in ('draft', 'waiting_payment', 'submitted', 'completed'):
                    isApplicationFormCompleted = True
                if surveilan.state in ('submitted', 'completed'):
                    isPaymentCompleted = True
                if surveilan.state in ('completed'):
                    isSelfAssessmentCompleted = True

                # get supporting evidence
                support_evidences = self.env['sis.esurveilan.support_evidence'].search([('esurveilan_id', '=', surveilan.id)])
                for se in support_evidences:
                    data_temp = {
                        "eventId": se.id or 0,
                        "eventName": se.event_name or '',
                        "eventDate": se.event_date or '',
                        "eventOrganizer": se.event_organizer or '',
                        "eventSpeaker": se.event_speaker or '',
                        "eventFileUrl": se.event_supporting_evidence or ''
                    }
                    supportingEvidence.append(data_temp)

                data = {
                    "id": surveilan.id,
                    "status": surveilan.state or '',
                    "paymentStatus": surveilan.status_pembayaran or '',
                    # "isApplicationFormCompleted": isApplicationFormCompleted,
                    # "isPaymentCompleted": isPaymentCompleted,
                    # "isSelfAssessmentCompleted": isSelfAssessmentCompleted,
                    "certificateId": surveilan.sertifikat.id,
                    "certificateNumber": surveilan.sertifikat.code,
                    "createdDate": (datetime.strptime(surveilan.create_date, DATETIME_FORMAT) + timedelta(hours=7)).strftime("%Y-%m-%d"),
                    "schema": {
                        "id": surveilan.skema_sertifikasi.id or False,
                        "name": surveilan.skema_sertifikasi.name or ''
                    },
                    "publishedDate": surveilan.sertifikat.tanggal_sk or '',
                    "expiredDate": surveilan.sertifikat.kadaluarsa or '',
                    "competencies": {
                        "id": surveilan.skema_sertifikasi.bidang_uji.id or False,
                        "name": surveilan.skema_sertifikasi.bidang_uji.name or ''
                    },
                    "blankoNumber": surveilan.sertifikat.no_blanko or '',
                    "publisher": surveilan.certificate_publisher or '',
                    "documentUrl": surveilan.certificate_file or '',
                    "certificateFile": surveilan.certificate_file or '',
                    "invoice": {
                        "transactionId": pembayaran.transaction_id or False,
                        "invoiceId": pembayaran.invoice_id.id or False,
                        "price": pembayaran.biaya_sertifikasi or False,
                        "paymentType": pembayaran.tipe_pembayaran or False,
                        "paymentMethodId": pembayaran.payment_method.id or False,
                        "paymentImageUrl": pembayaran.payment_method.image or False,
                        "expiredDateTime": pembayaran.invoice_id.tanggal_jatuh_tempo or False,
                        "vaNumber": pembayaran.va_number or False,
                        "guideline": [
                            {
                                "title": pembayaran.payment_method.name or False,
                                "desc": pembayaran.payment_method.desc or False
                            }
                        ]
                    },
                    "supportingEvidences": supportingEvidence,
                    "isPersonalInfoCompleted": surveilan.is_personal_info_completed or False,
                    "isSurveillanceInfoCompleted": surveilan.is_surveilan_info_completed or False,
                    "isSelfAssessmentCompleted": surveilan.is_self_assessment_completed or False,
                    "isBookingCompleted": surveilan.is_booking_completed or False,
                    "certificateFileUrl": surveilan.certificate_file or '',
                    "paymentType": pembayaran.tipe_pembayaran or False,
                    "testPrice": surveilan.surveilan_test_price or 0
                }

                return self._general_return(200, 'success', data)
            else:
                return self._general_return(400, 'RPC:Data tidak ditemukan.')
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        #except Exception as err:
        #    return self._general_return(400, str(err))

    #TESTED
    @api.model
    def get_surveilan_self_assessment(self, user_type, user_id, params=None):
        try:
            #test/assessment get data data
            total = 0
            data = []
            temp_data = []
            surveilan = self.env['sis.esurveilan'].sudo().browse(params)
            surveilan_test_ids = surveilan.surveilan_test
            #surveilan_assessment_ids = surveilan.skema_sertifikasi.skema_surveilan_assessment
            surveilan_assessment_ids = self.env['sis.md.surveilan.assessment_question'].search([('type', '=', 'form'), ('active', '=', True)])

            env_test_surveilan = self.env['sis.esurveilan.test']

            if not surveilan_test_ids:
                for surveilan_assessment in surveilan_assessment_ids:
                    for sub_assessment in surveilan_assessment.assessment_question_sub:
                        dict_assessment = {
                            'esurveilan_id': surveilan.id,
                            'id_surveilan_assessment_category': surveilan_assessment.id_surveilan_assessment_category.id,
                            'id_assessment_question': surveilan_assessment.id,
                            'id_assessment_question_sub': sub_assessment.id,
                            "type": sub_assessment.type,
                            "jawaban": ''
                        }
                        env_test_surveilan.sudo().create(dict_assessment)

            for test in self.env['sis.esurveilan'].sudo().browse(params).surveilan_test:
                categ = test.id_surveilan_assessment_category
                question = test.id_assessment_question
                child = test
                jawaban = test.jawaban
                temp_data.append([categ, question, child])

            dictx = defaultdict(lambda: defaultdict(list))
            for each in temp_data:
                dictx[each[0]][each[1]].append(each[2])

            temp_dict = dict(dictx)
            for i in range(0, len(temp_dict)):
                test_categ = (temp_dict.keys())[i]
                temp_questions = dict((temp_dict.values())[i])
                question = []
                for j in range (0, len(temp_questions)):
                    quest = (temp_questions.keys())[j]
                    temp_sub_question = (temp_questions.values())[j]
                    sub_quest = []
                    for k in temp_sub_question:
                        if k.id_assessment_question_sub.active == True:
                            isDisabled = False
                        else:
                            isDisabled = True
                        sub_quest.append(
                            {
                                'id': k.id,
                                'name': k.id_assessment_question_sub.name,
                                'formType': k.type,
                                'value': k.jawaban,
                                'isDisabled': isDisabled
                            }
                        )
                        total = total + 1
                    question.append(
                        {
                            'question': quest.name,
                            'child': sub_quest
                        }
                    )
                vals = {
                    'label': test_categ.name,
                    'item': question
                }
                data.append(vals)

            meta = {'totalQuestions': total or 47}
            return self._general_return(200, 'success', data, meta)
        except Exception as err:
            return self._general_return(400, str(err))

    # TESTED
    @api.model
    def update_surveilan_self_assessment(self, user_type, user_id, params=None):
        #try:
        valid = True
        surveilan = self.env['sis.esurveilan'].sudo().browse(params['surveillanceId'])
        if surveilan:
            # input e-surveilan test
            self_assessment = params['selfAssessmentForm']
            for each in self_assessment:
                subquestion_id = each['id']
                subquestion_value = each['value']
                test_surveilan = self.env['sis.esurveilan.test'].browse(each['id'])
                subquestion = self.env['sis.md.surveilan.assessment_question_sub'].search([('id', '=', subquestion_id)])

                # add surveilan test
                if not test_surveilan:
                    for sq in subquestion:
                        data_temp = {
                            'esurveilan_id': params['surveillanceId'] or '',
                            'id_surveilan_assessment_category': sq.id_assessment_question.id_surveilan_assessment_category.id or 0,
                            'id_assessment_question': sq.id_assessment_question.id or 0,
                            'id_assessment_question_sub': sq.id or 0,
                            # 'type': sq.type or '',
                            # 'jawaban': subquestion_value or ''
                            'type': each['formType'] or sq.type,
                            'jawaban': each['value'] or ''
                        }
                        self.env['sis.esurveilan.test'].create(data_temp)
                # update surveilan test
                else:
                    for ts in test_surveilan:
                        #sq.write({'jawaban': subquestion_value})
                        ts.write({'type': each['formType']})
                        ts.write({'jawaban': each['value']})

            # input e-surveilan test result
            result_surveilan = self.env['sis.esurveilan.result'].search([('esurveilan_id', '=', params['surveillanceId'])])
            #result_question = self.env['sis.md.surveilan.assessment_question'].search([('type', '=', 'result'), ('active', '=', True)])
            result_question = self.env['sis.md.surveilan.assessment_question'].search([('active', '=', True)])

            # add surveilan result
            # if not result_surveilan:
            #     for rq in result_question:
            #         data_temp = {
            #             'esurveilan_id': params['surveilan_id'] or '',
            #             'id_surveilan_assessment_category': rq.id_surveilan_assessment_category.id or 0,
            #             'id_assessment_question': rq.id or 0,
            #             'jawaban': 'yes' or ''
            #         }
            #         print(data_temp)
            #         self.env['sis.esurveilan.result'].create(data_temp)
            # # update surveilan result
            # else:
            #     for rq in result_question:
            #         rq.write({'jawaban': 'yes'})

            if valid:
                surveilan.write({'is_self_assessment_completed': 1})
                surveilan.write({'state': 'draft'})

        return self._general_return(code=200, message='Surveilance detail self assessment berhasil di perbarui', data=[], meta={})
        #except Exception as err:
        #    return self._general_return(400, str(err))

    # SURVEILAN PAYMENT
    @api.model
    def get_surveilan_payment(self, user_type, user_id):
        try:
            data_payment = []

            payment_category = self.env['sis.md.payment_category'].search([('active', '=', True)])
            for category in payment_category:
                data_payment_temp = []
                payments = self.env['sis.md.payment'].search([('id_payment_category', '=', category.id)])
                for payment in payments:
                    data_temp = {
                        'id': payment.id or '',
                        'type': category.code or '',
                        'name': payment.name or '',
                        'imageUrl': payment.image or '',
                        'desc': payment.desc or ''
                    }
                    data_payment_temp.append(data_temp)

                data_category_temp = {
                    'id': category.id,
                    'label': category.name,
                    'type': category.code,
                    'options': data_payment_temp
                }
                data_payment.append(data_category_temp)

            if data_payment:
                return self._general_return(200, 'success', data_payment)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(400, str(err))

    @api.model
    def confirm_payment(self, user_type, user_id, transaction_id):
        try:
            if transaction_id:
                # invoice = self.env['sis.invoice'].sudo().browse(transaction_id)
                # if invoice:
                #     # set invoice to paid
                #     invoice.write({'state': 'paid'})
                #
                #     # set surveilan payment to paid if any
                #     if invoice.surveilan_id:
                #         pembayaran = self.env['sis.esurveilan.pembayaran'].search([('esurveilan_id', '=', invoice.surveilan_id)])
                #         if pembayaran:
                #             pembayaran.write({'invoice_id': invoice.id})
                #             pembayaran.write({'status_pembayaran': 'paid'})
                #
                #         surveilan = self.env['sis.esurveilan'].search([('id', '=', invoice.surveilan_id)])
                #         if surveilan:
                #             surveilan.write({'status_pembayaran': 'paid'})
                #     return self._general_return(200, 'success')
                # else:
                #     return self._general_return(400, 'RPC:Invoice tidak ditemukan.')
                pembayaran = self.env['sis.esurveilan.pembayaran'].search([
                    ('transaction_id', '=', transaction_id)
                ])
                if pembayaran:
                    pembayaran.write({'status_pembayaran': 'paid'})

                    surveilan = self.env['sis.esurveilan'].search([('id', '=', pembayaran.esurveilan_id.id)])
                    if surveilan:
                        surveilan.write({'status_pembayaran': 'paid'})
                    return self._general_return(200, 'success')
                else:
                    return self._general_return(400, 'RPC:Invoice tidak ditemukan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        except Exception as err:
            return self._general_return(400, str(err))
    # SURVEILAN PAYMENT

    @api.model
    def get_surveilan_result(self, user_type, user_id, surveilan_id):
        try:
            data_result = []

            surveilan_category = self.env['sis.md.surveilan.assessment_category'].search([('active', '=', True)])
            for category in surveilan_category:
                data_result_temp = []
                results = self.env['sis.esurveilan.result'].search([('esurveilan_id', '=', surveilan_id), ('id_surveilan_assessment_category', '=', category.id)])

                if results:
                    for result in results:
                        data_temp = {
                            'id': result.id_assessment_question.id or 0,
                            'question': result.id_assessment_question.name or '',
                            'answer': result.jawaban or ''
                        }
                        data_result_temp.append(data_temp)

                    data_category_temp = {
                        'id': category.id or 0,
                        'label': category.name or '',
                        'item': data_result_temp
                    }
                    data_result.append(data_category_temp)

            if data_result:
                return self._general_return(200, 'success', data_result)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.')
        except Exception as err:
            return self._general_return(400, str(err))

    # SUPPORTING EVIDENCE
    # NOT USED YET
    @api.model
    def update_surveilan_supporting_evidence(self, user_type, user_id, evidence_id, params=None):
        try:
            if evidence_id and params:
                supporting_evidence = self.env['sis.esurveilan.support_evidence'].sudo().browse(evidence_id)
                if supporting_evidence:
                    supporting_evidence.write({'event_name': params['eventName'] or ''})
                    supporting_evidence.write({'event_date': params['eventDate'] or ''})
                    supporting_evidence.write({'event_organizer': params['eventOrganizer'] or ''})
                    supporting_evidence.write({'event_speaker': params['eventSpeaker'] or ''})
                    supporting_evidence.write({'event_supporting_evidence': params['eventFile'] or ''})
                    return self._general_return(200, 'success')
                else:
                    return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        except Exception as err:
            return self._general_return(400, str(err))

    # TESTED
    @api.model
    def upload_surveilan_supporting_evidence(self, user_type, user_id, params=None):
        try:
            if params:
                surveilan_id = params['surveillanceId'] or ''
                surveilan = self.env['sis.esurveilan'].sudo().search([('id', '=', surveilan_id)])
                if surveilan:
                    data_temp = {
                        'esurveilan_id': surveilan_id,
                        'event_name': params['eventName'] or '',
                        'event_date': params['eventDate'] or '',
                        'event_speaker': params['eventOrganizer'] or '',
                        'event_organizer': params['eventSpeaker'] or '',
                        'event_supporting_evidence': params['eventFile'] or ''
                    }
                    self.env['sis.esurveilan.support_evidence'].create(data_temp)
                    return self._general_return(code=200, message='Bukti pendukung berhasil di perbarui', data=[], meta={})
                else:
                    return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan. Data Surveilan tidak ditemukan')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        except Exception as err:
            return self._general_return(400, str(err))

    # TESTED
    @api.model
    def delete_surveilan_supporting_evidence(self, user_type, user_id, evidence_id=None):
        try:
            if evidence_id:
                self.env['sis.esurveilan.support_evidence'].sudo().browse(evidence_id).unlink()
                return self._general_return(200, 'success')
            else:
                return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')
        except Exception as err:
            return self._general_return(400, str(err))
    # SUPPORTING EVIDENCE

    @api.model
    def update_surveilan_detail(self, user_type, user_id, params=None):
        #try:
        peserta = self.env['sis.kontak.partner'].search([('id', '=', user_id)])
        if not peserta.id:
            return self._general_return(400, "Peserta Tidak Ditemukan")

        surveilan = self.env['sis.esurveilan'].browse(params['surveillanceId'])
        surveilan_payment = self.env['sis.esurveilan.pembayaran'].search([
            ('esurveilan_id', '=', params['surveillanceId'])
        ])
        if surveilan:
            if ('certificateFile' in params):
                surveilan.write({'certificate_file': params['certificateFile']})
            if ('paymentType' in params):
                if surveilan_payment:
                    if surveilan_payment.status_pembayaran == 'unpaid':
                        for sp in surveilan_payment:
                            sp.write({'tipe_pembayaran': params['paymentType']})
                            sp.write({'payment_method': params['paymentMethodId']})
                    if surveilan_payment.status_pembayaran == 'fail':
                        self._surveilan_create_payment(params)
                else:
                    self._surveilan_create_payment(params)
                if params['paymentType'] == 'perusahaan':
                    surveilan.write({'state': 'completed'})
                else:
                    surveilan.write({'state': 'onProcess'})
            if ('testPrice' in params):
                surveilan.write({'surveilan_test_price': params['testPrice']})
            if ('isCompleted' in params):
                surveilan.write({'state': 'completed'})
            if ('isPersonalInfoCompleted' in params):
                surveilan.write({'is_personal_info_completed': params['isPersonalInfoCompleted']})
            if ('isSurveillanceInfoCompleted' in params):
                surveilan.write({'is_surveilan_info_completed': params['isSurveillanceInfoCompleted']})
            if ('isSelfAssessmentCompleted' in params):
                surveilan.write({'is_self_assessment_completed': params['isSelfAssessmentCompleted']})
            if ('isBookingCompleted' in params):
                surveilan.write({'is_booking_completed': params['isBookingCompleted']})

            return self._general_return(code=200, message='Surveilance detail berhasil di perbarui', data=[], meta={})
        else:
            return self._general_return(400, 'RPC:Data Surveilan tidak ditemukan.')
        #except Exception as err:
        #    return self._general_return(400, str(err))

    ####################################################################################################################
    # CUSTOM FUNCTION - START
    ####################################################################################################################
    # SURVEILAN UPDATE
    def _surveilan_create_payment(self, params):
        transaction_id, status = '', 'unpaid'
        surveilan = self.env['sis.esurveilan'].browse(params['surveillanceId'])
        if surveilan and params['paymentMethodId']:
            if 'transactionId' in params:
                transaction_id = params['transactionId']
            if params['paymentType'] == 'perusahaan':
                status = 'paid'
            payment = self.env['sis.md.payment'].browse(params['paymentMethodId'])
            vals = {
                'esurveilan_id': params['surveillanceId'] or False,
                'nama_bank': payment.name or '',
                'skema_sertifikasi': surveilan.skema_sertifikasi.id or False,
                'biaya_sertifikasi': surveilan.surveilan_test_price or 0,
                'tipe_pembayaran': params['paymentType'] or 'perusahaan',
                'tanggal_pembayaran': datetime.today(),
                'status_pembayaran': status,
                'payment_category': payment.id_payment_category.id or False,
                'payment_method': params['paymentMethodId'] or False,
                'transaction_id': transaction_id or ''
            }
            print(vals)
            self.env['sis.esurveilan.pembayaran'].create(vals)

    # SURVEILAN ADD
    # TESTED
    def _surveilan_create_sertifikat(self, certificate_no, skema_sertifikasi, user_id, jenis_sertifikat, no_blanko, published_date, expired_date, title=None):
        user = self.env['sis.kontak.partner'].sudo().browse(user_id)
        skema_sertifikasi_data = self.env['sis.md.skema_sertifikasi'].sudo().browse(skema_sertifikasi)
        masa_berlaku = self.env['sis.md.masa_berlaku_sertifikat'].sudo().search([('id_schema', '=', skema_sertifikasi), ('tipe_asesi', '=', user.tipe_asesi.id)])
        tanggal_uji, start_time, end_time = datetime.today(), '2022-06-07', '2022-06-07'

        tanggal_kadaluarsa_datetime = tanggal_uji + relativedelta(years=masa_berlaku.expiry)
        tanggal_kadaluarsa = tanggal_kadaluarsa_datetime.strftime("%Y-%m-%d %H:%M:%S")
        tahun_ujian = tanggal_uji.strftime("%Y")
        if jenis_sertifikat == 'kompetensi':
            seq_sert = self.env['sis.test.sertifikat_sequence'].search(
                [('jenis_sertifikat', '=', jenis_sertifikat), ('tahun', '=', tanggal_uji.strftime("%Y"))],
                limit=1)
            str_no_urut = str(seq_sert.no_urut)
            no_urut = str_no_urut.zfill(7)
            data_temp = {
                #'code': '64120 ' + skema_sertifikasi_data.code_field + skema_sertifikasi_data.kualifikasi_kkni.code + no_urut + str(tahun_ujian),
                'code': certificate_no,
                'no_blanko': no_blanko or '',
                'jenis_sertifikat': jenis_sertifikat,
                'category': user.category,
                'peserta_uji': user.id,
                'kode_lap_usaha': '64120',
                'waktu_ujian': start_time,
                'skema_sertifikasi': skema_sertifikasi_data.id,
                'kode_kkni': skema_sertifikasi_data.kualifikasi_kkni.code,
                'kode_bid_pekerjaan': skema_sertifikasi_data.code_field,
                'kadaluarsa': expired_date or tanggal_kadaluarsa,
                'tanggal_sk': published_date or end_time,
                'no_urut': no_urut,
                'tahun_ujian': tahun_ujian
            }
            is_had_sertifikat = self.env['sis.test.sertifikat'].sudo().search(
                [
                    ('jenis_sertifikat', '=', jenis_sertifikat),
                    ('peserta_uji', '=', user.id),
                    ('skema_sertifikasi', '=', skema_sertifikasi_data.id),
                    ('state', 'in', ['draft', 'released'])
                ]
            )
        else:
            seq_sert = self.env['sis.test.sertifikat_sequence'].search(
                [('jenis_sertifikat', '=', 'gelar_profesi'), ('tahun', '=', tanggal_uji.strftime("%Y"))],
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
                'waktu_ujian': start_time,
                'tanggal_sk': end_time,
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
            return is_had_sertifikat.id

    # SURVEILAN LISTING
    # TESTED
    def _get_certificate_list(self, user_id, params=None, pagination=None):
        try:
            data_surveilan = []
            surveilan_count = 0
            page, per_page, offset, limit, query_paging = self._surveilan_listing_pagination(pagination) # pagination
            filters_data, query_sort, query_filter = self._surveilan_listing_search_sort(params, 'sts') # search filter and sort
            query_user = " AND sts.peserta_uji = " + str(user_id) # filter user

            # FOR PAGINATION
            sql_count = '''SELECT COUNT(*) as total FROM sis_test_sertifikat sts
                        LEFT JOIN sis_esurveilan ss ON sts.id = ss.sertifikat
                        WHERE sts.state NOT IN ('cancelled') 
                        AND (ss.state = 'draft' OR ss.id is null)
                    ''' + query_filter + query_user
            self._cr.execute(sql_count)
            for data_count in self._cr.dictfetchall():
                surveilan_count = data_count.get('total')

            total_data = surveilan_count
            total_page = math.ceil(float(total_data) / float(limit))

            pagination_data = {
                'page': int(page),
                'perPage': int(per_page),
                'totalPage': int(total_page),
                'totalData': int(total_data)
            }

            # GET THE DATA
            sql = '''SELECT sts.id as certificate_id, ss.id as surveilan_id, sts.state as state, sts.code as code, 
                        sts.create_date, sts.kadaluarsa, sts.no_blanko, sts.skema_sertifikasi, sms.name as skema_name, 
                        ss.state as surveilan_status, sep.status_pembayaran, sts.tanggal_sk
                        FROM sis_test_sertifikat sts
                        LEFT JOIN sis_esurveilan ss ON sts.id = ss.sertifikat
                        LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = sts.skema_sertifikasi
                        LEFT JOIN sis_esurveilan_pembayaran sep ON sep.esurveilan_id = ss.id
                        WHERE sts.state NOT IN ('cancelled') AND (ss.state = 'draft' OR ss.id is null)
                    ''' + query_filter + query_user + query_sort + query_paging
            self._cr.execute(sql)
            for data in self._cr.dictfetchall():
                status = self._surveilan_get_status(data.get('surveilan_status'), data.get('kadaluarsa'))
                data_surveilan_temp = {
                    "id": data.get('surveilan_id') or 0,
                    "status": status or False,
                    "certificateId": data.get('certificate_id') or '',
                    "certificateNumber": data.get('code') or '',
                    "paymentStatus": data.get('status_pembayaran') or 'unpaid',
                    "publishedDate": data.get('tanggal_sk') or '',
                    "expiredDate": data.get('kadaluarsa') or '',
                    "blankoNumber": data.get('no_blanko') or '',
                    "schema": {
                        "id": data.get('skema_sertifikasi') or False,
                        "name": data.get('skema_name') or ''
                    }
                }
                data_surveilan.append(data_surveilan_temp)

            meta = {
                'pagination': pagination_data,
                'filters_data': filters_data
            }

            if data_surveilan:
                return self._general_return(200, 'success', data_surveilan, meta)
            else:
                return self._general_return(200, 'RPC:Data tidak ditemukan.', [], meta)
        except Exception as err:
            return self._general_return(400, str(err))

    # TESTED
    def _get_surveilan_list(self, user_id, params=None, pagination=None):
        #try:
        data_surveilan = []
        surveilan_count = 0
        page, per_page, offset, limit, query_paging = self._surveilan_listing_pagination(pagination)  # pagination
        filters_data, query_sort, query_filter = self._surveilan_listing_search_sort(params, 'ss')  # search filter and sort
        query_user = " AND ss.peserta = " + str(user_id)  # filter user

        # FOR PAGINATION
        sql_count = '''SELECT COUNT(*) as total FROM sis_esurveilan ss
                    LEFT JOIN sis_test_sertifikat sts ON sts.id = ss.sertifikat
                    WHERE ss.state IN ('cancelled', 'completed', 'rejected', 'onProcess')
                ''' + query_filter + query_user
        self._cr.execute(sql_count)
        for data_count in self._cr.dictfetchall():
            surveilan_count = data_count.get('total')

        total_data = surveilan_count
        total_page = math.ceil(float(total_data) / float(limit))

        pagination_data = {
            'page': int(page),
            'perPage': int(per_page),
            'totalPage': int(total_page),
            'totalData': int(total_data)
        }

        # GET THE DATA
        sql = '''SELECT sts.id as certificate_id, ss.id as surveilan_id, ss.state as state, sts.code as code, 
                    sts.create_date, sts.kadaluarsa, sts.no_blanko, ss.skema_sertifikasi, sms.name as skema_name,
                    sep.status_pembayaran, sts.tanggal_sk
                    FROM sis_esurveilan ss
                    LEFT JOIN sis_test_sertifikat sts ON sts.id = ss.sertifikat
                    LEFT JOIN sis_md_skema_sertifikasi sms ON sms.id = ss.skema_sertifikasi
                    LEFT JOIN sis_esurveilan_pembayaran sep ON sep.esurveilan_id = ss.id
                    WHERE ss.state IN ('cancelled', 'completed', 'rejected', 'onProcess') 
                ''' + query_filter + query_user + query_sort + query_paging

        self._cr.execute(sql)
        for data in self._cr.dictfetchall():
            data_surveilan_temp = {
                "id": data.get('surveilan_id'),
                "status": data.get('state') or 'draft',
                "certificateId": data.get('certificate_id') or '',
                "certificateNumber": data.get('code') or '',
                "paymentStatus": data.get('status_pembayaran') or 'unpaid',
                "publishedDate": data.get('tanggal_sk') or '',
                "expiredDate": data.get('kadaluarsa') or '',
                "blankoNumber": data.get('no_blanko') or '',
                "schema": {
                    "id": data.get('skema_sertifikasi') or False,
                    "name": data.get('skema_name') or ''
                }
            }
            data_surveilan.append(data_surveilan_temp)

        meta = {
            'pagination': pagination_data,
            'filters_data': filters_data
        }

        if data_surveilan:
            return self._general_return(200, 'success', data_surveilan, meta)
        else:
            return self._general_return(200, 'RPC:Data tidak ditemukan.', [], meta)
        # except Exception as err:
        #     return self._general_return(400, str(err))

    # TESTED
    def _surveilan_get_status(self, state='', expired_date=''):
        today = datetime.today()
        surveilan_expire_limit = self.env['ir.config_parameter'].get_param('surveilan_expire_limit', 30)
        #expired_limit = 10  # days
        diff = datetime.strptime(expired_date, '%Y-%m-%d') - today
        print(diff.days)
        print(surveilan_expire_limit)
        if state:
            status = state
        else:
            if diff.days >= int(surveilan_expire_limit):
                status = 'active'
            else:
                status = 'willExpired'
        return status

    # TESTED
    def _surveilan_listing_pagination(self, pagination=None):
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

        return page, per_page, offset, limit, query_paging

    def _surveilan_listing_search_sort(self, params, type='ss'):
        filters_data = {}
        sort_type = 'ASC'
        query_filter, query_sort, sort_by_query = '', '', ''
        if params:
            if 'certificateNumber' in params:
                query_filter = query_filter + " AND sts.code = '" + str(params['certificateNumber']) + "'"
                filters_data['certificateNumber'] = params['certificateNumber']

            if 'createdDate' in params:
                query_filter = query_filter + " AND (" + type + ".create_date + interval '7 hours')::DATE = '%s'" % (
                    str(params['createdDate']))
                filters_data['createdDate'] = params['createdDate']

            if 'searchBy' in params and 'searchQuery' in params:
                search_by = params['searchBy']
                if search_by == 'certificateNumber':
                    search_by =  'sts.code'
                    query_filter = query_filter + " AND " + str(search_by) + " LIKE '%" + str(params['searchQuery']) + "%'"
                if search_by == 'createdDate':
                    search_by = type + ".create_date"
                    query_filter = query_filter + " AND (%s + interval '7 hours')::DATE = '%s'" % (str(search_by), str(params['searchQuery']))
                filters_data['searchBy'] = search_by
                filters_data['searchQuery'] = params['searchQuery']

            if 'sortType' in params:
                sort_type = params['sortType']

            if 'sortBy' in params:
                sort_by = params['sortBy']
                if sort_by == 'status':
                    sort_by_query = type + '.state'
                if sort_by == 'certificateNumber':
                    sort_by_query =  'sts.code'
                if sort_by == 'createdDate':
                    sort_by_query = type + '.create_date'
                query_sort = " ORDER BY " + str(sort_by_query) + " " + sort_type
                filters_data['sortBy'] = sort_by
                filters_data['sortType'] = sort_type

        return filters_data, query_sort, query_filter
    # SURVEILAN LISTING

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
    ####################################################################################################################
    # CUSTOM FUNCTION - END
    ####################################################################################################################
