# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class Asesmen2Api(models.Model):
    _name = 'sis.asesmen2.api'
    _description = 'SIS Asesmen2 API'

    ### FORM 2B - ASESMEN MANDIRI
    @api.model
    def get_asesmen_mandiri(self, user_type, user_id, id=None):
        # try:
        data_asesmen = {}

        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                # data asesor recommendation
                asesor_recommendation = ''
                if a.asesor_recommendation_2b == 1:
                    asesor_recommendation = 1
                if a.asesor_recommendation_2b == 2:
                    asesor_recommendation = 2

                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)
                data_asesi = self.env['sis.asesmen.api']._get_asesi_data(id, '2b')
                data_asesor = self.env['sis.asesmen.api']._get_asesor_data(id, '2b', asesor_recommendation)

                # data unit kompetensi
                unit_competency = self.env['sis.asesmen.unit_competency'].search([('asesmen', '=', id)])
                if unit_competency:
                    data_unit_competency = []
                    sql = '''SELECT * FROM sis_md_unit_kompetensi WHERE active = %s AND id_schema = %s'''
                    self._cr.execute(sql, (True, a.skema_sertifikasi.id))
                    for data in self._cr.dictfetchall():
                        unit_competency_id = data.get('id')
                        # data element
                        data_element = []
                        sql2 = '''SELECT * FROM sis_md_element_uk WHERE active = %s AND id_unit_kompetensi = %s'''
                        self._cr.execute(sql2, (True, unit_competency_id))
                        for data2 in self._cr.dictfetchall():
                            element_id = data2.get('id')
                            unit_competency = self.env['sis.asesmen.unit_competency'].search(
                                [('asesmen', '=', id), ('element', '=', element_id)])
                            if unit_competency:
                                for u in unit_competency:
                                    data_temp2 = {
                                        'id': element_id or '',
                                        'title': data2.get('name') or '',
                                        'file': u.bukti_relevan_link or '',
                                        'isCompetent': u.is_competent or False,
                                        'docName': u.bukti_relevan or ''
                                    }
                                    data_element.append(data_temp2)

                        data_temp = {
                            'title': data.get('title') or '',
                            'content': data_element
                        }
                        data_unit_competency.append(data_temp)
                else:
                    data_unit_competency = self.env['sis.asesmen.api']._get_unit_competency_with_element_data(a.skema_sertifikasi.id)

                data_asesmen = {
                    'formUrl': 'http://www.orimi.com/pdf-test.pdf',
                    'certificationData': data_certificate,
                    'guidance': '',
                    'assessmentRecommendation': asesor_recommendation,
                    'unitCompetencies': data_unit_competency,
                    'asesiInfo': data_asesi,
                    'asesorInfo': data_asesor,
                    'asesorNote': a.asesor_recommendation_note_2b or ''
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #    return self._general_return(500, str(err))

    @api.model
    def post_asesmen_mandiri(self, user_type, user_id, params=None):
        data_unit_competency = []
        data_invoice = {}
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        asesor_recommendation = ''

        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            if 'unitCompetencies' in params:
                for uk in params['unitCompetencies']:
                    if 'id' in uk:
                        unit_competency = self.env['sis.asesmen.unit_competency'].search(
                            [('asesmen', '=', id), ('element', '=', uk['id'])])
                        if unit_competency:
                            for u in unit_competency:
                                u.write({'is_competent': uk['isCompetent']})
                                u.write({'bukti_relevan_link': uk['file']})
                                u.write({'bukti_relevan': uk['docName']})
                        else:
                            data_temp = {
                                'element': uk['id'] or '',
                                'asesmen': id or '',
                                'is_competent': uk['isCompetent'],
                                'bukti_relevan_link': uk['file'],
                                'bukti_relevan': uk['docName']
                            }
                            self.env['sis.asesmen.unit_competency'].create(data_temp)
                            data_unit_competency.append(data_temp)

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            for a in asesmen:
                if 'assessmentRecommendation' in params:
                    if params['assessmentRecommendation'] == 1:
                        asesor_recommendation = 1
                    else:
                        asesor_recommendation = 2
                    a.write({'asesor_recommendation_2b': asesor_recommendation})

                if user_type == 'asesi':
                    if 'action' in params:
                        if params['action'] == 'submit':
                            if a.state == 'draft':
                                a.write({'state': 'submitted'})
                                a.write({'requested_date': today})
                    if 'currentAsesiStep' in params:
                        if a.tipe_pembayaran == 2: # perusahaan
                            a.write({'current_asesi_step': params['currentAsesiStep']})
                    if 'asesiSign' in params:
                        if params['asesiSign']:
                            a.write({'signature_asesi_2b': params['asesiSign']})
                            a.write({'signature_asesi_2b_date': today})

                    if a.tipe_pembayaran == 1:
                        # create invoice untuk pembayaran pribadi
                        if a.invoice:
                            data_invoice = {'invoiceId': a.invoice.id}
                        #if a.peserta and a.invoice.id is False:
                        else:
                            data_invoice = self._create_invoice(a)
                else:
                    if 'currentAsesiStep' in params:
                        a.write({'current_asesi_step': params['currentAsesiStep']})
                    if 'currentAsesorStep' in params:
                        a.write({'current_asesor_step': params['currentAsesorStep']})
                    if 'asesorSign' in params:
                        if params['asesorSign']:
                            a.write({'signature_asesor_2b': params['asesorSign']})
                            a.write({'signature_asesor_2b_date': today})
                    #if 'assessmentRecommendation' in params:
                    #    a.write({'current_asesor_step': params['assessmentRecommendation']})

                    if asesor_recommendation == 2:
                        a.write({'state': 'rejected'})
                        if 'asesorNote' in params:
                            a.write({'asesor_recommendation_note_2b': params['asesorNote']})
                    else:
                        if 'action' in params:
                            if params['action'] == 'submit':
                                if a.state == 'confirmed' or a.state == 'submitted':
                                    a.write({'state': 'approved'})
                                    a.write({'approved_date': today})

        #if data_unit_competency:
        return self.env['sis.asesmen.api']._general_return(200, 'success', data_invoice)
        #else:
        #    return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses pembuatan data asesmen mandiri, gagal.')

    def _create_invoice(self, a):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        data_invoice = {}
        biaya_uji = 0

        if a.tipe_pembayaran == 1:
            tipe_pembayaran = 'pribadi'
        else:
            tipe_pembayaran = 'perusahaan'

        # biaya uji
        # biaya_uji_data = self.env['sis.md.biaya_uji'].search([
        #     ('id_schema', '=', a.skema_sertifikasi.id), ('metode_uji', '=', a.tujuan_asesmen.id),
        #     ('tipe_asesi', '=', a.peserta.tipe_asesi.id), ('state', '=', 'approved')
        # ])
        biaya_uji_data = self.env['sis.md.biaya_uji'].search([
            ('id_schema', '=', a.skema_sertifikasi.id), ('tujuan_asesmen', '=', a.tujuan_asesmen2.id),
            ('tipe_asesi', '=', a.peserta.tipe_asesi.id), ('state', '=', 'approved')
        ])
        for bu in biaya_uji_data:
            biaya_uji = bu.price

        temp1 = {
            'kegiatan': a.kegiatan.id or '',
            'sesi': a.kegiatan_sesi.id or '',
            'skema_sertifikasi': a.skema_sertifikasi.id or '',
            'bidang_uji': a.bidang_uji.id or '',
            'tipe_pembayaran': tipe_pembayaran or '',
            'customer': a.peserta.id or '',
            'institusi': a.institusi.id or '',
            'tanggal_tagihan': today,
            'tanggal_jatuh_tempo': today,
            'state': 'open',
            'total_sebelum_pajak': biaya_uji,
            'reason': '',
        }

        invoice = self.env['sis.invoice'].create(temp1)
        if invoice:
            temp2 = {
                'invoice': invoice.id,
                'skema_sertifikasi': a.skema_sertifikasi.id or '',
                'bidang_uji': invoice.id or '',
                'jumlah_pesanan': '1',
                'keterangan': '',
                'harga_satuan': biaya_uji
            }
            self.env['sis.invoice.rincian'].create(temp2)

            temp3 = {
                'invoice': invoice.id,
                'peserta': a.peserta.id,
                'biaya': biaya_uji,
                'tanggal_uji': a.tanggal_uji
            }
            self.env['sis.invoice.peserta'].create(temp3)
        if invoice:
            data_invoice = {'invoiceId': invoice.id}
            a.write({'invoice': invoice.id})

        return data_invoice