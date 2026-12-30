# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math

class AsesmenApi(models.Model):
    _name = 'sis.asesmen.api'
    _description = 'SIS Asesmen API'

    @api.model
    def get_asesmen_detail(self, user_type, user_id, id=None):
        data_asesmen = {}
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        current_asesi_step, current_asesor_step = 0, 0
        is_manual_sign, is_reschedule_allowed = False, False

        if user_type and user_id:
            invalid_user_type = self._is_asesor_or_asesi(user_type)
            if invalid_user_type:
                return invalid_user_type

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    # sign config
                    asesmen_sign = self.env['sis.assessment.config.sign'].search([
                        ('asessment_purpose_id', '=', a.tujuan_asesmen2.id),
                        ('bidang_uji_id', '=', a.bidang_uji.id),
                        ('skema_sertifikasi_id', '=', a.skema_sertifikasi.id),
                        ('active', '=', True)
                    ])
                    if asesmen_sign:
                        for asign in asesmen_sign:
                            signature_option = asign.signature_options or ''
                            if signature_option == 'wet':
                                is_manual_sign = True

                    # max config
                    asesmen_max_day = self.env['sis.assessment.config.max_day'].search([
                        ('asessment_purpose_id', '=', a.tujuan_asesmen2.id),
                        ('bidang_uji_id', '=', a.bidang_uji.id),
                        ('skema_sertifikasi_id', '=', a.skema_sertifikasi.id),
                        ('active', '=', True)
                    ])
                    if asesmen_max_day:
                        for amd in asesmen_max_day:
                            if a.tanggal_uji:
                                max_day = amd.max_days
                                diff = abs((datetime.strptime(today, '%Y-%m-%d') - datetime.strptime(a.tanggal_uji, '%Y-%m-%d')).days)
                                print(diff)
                                print(max_day)
                                if int(diff) < int(max_day):
                                    is_reschedule_allowed = False
                                else:
                                    is_reschedule_allowed = True

                    if int(a.current_asesi_step) > 0:
                        current_asesi_step = int(a.current_asesi_step) + 1
                    if int(a.current_asesor_step) > 0:
                        current_asesor_step = int(a.current_asesor_step) + 1
                    data_asesmen = {
                        'assessmentId': a.id,
                        'status': a.state or '',
                        'currentAsesiStep': int(a.current_asesi_step),
                        'currentAsesorStep': int(a.current_asesor_step),
                        'paymentType': a.tipe_pembayaran or '',
                        'isManualSign': is_manual_sign or False,
                        'invoiceId': a.invoice.id or '',
                        'paymentStatus': a.invoice.state or '',
                        'mapa1': a.skema_sertifikasi.mapa1 or '',
                        'mapa2': a.skema_sertifikasi.mapa2 or '',
                        'isRescheduleAllowed': is_reschedule_allowed or False,
                        'isCompetent': a.is_competent or ''
                    }
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    @api.model
    def get_asesmen_list(self, user_type, user_id, params=None, pagination=None):
        #try:
        data_interview = []
        filters_data = {}
        asesmen_count = 0
        query_filter, query_sort, query_user = '', '', ''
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

            if user_type == 'asesi':
                query_user = ' AND peserta = ' + str(user_id)
            elif user_type == 'asesor':
                query_user = ' AND asesor_1 = ' + str(user_id)

            # for asesmen search filter and sort
            if params:
                if 'approvedDate' in params:
                    query_filter = query_filter + " AND sa.approved_date >= '" + str(params['approvedDate']) + "'"
                    filters_data['approvedDate'] = params['approvedDate']

                if 'requestedDate' in params:
                    query_filter = query_filter + " AND sa.requested_date <= '" + str(params['requestedDate']) + "'"
                    filters_data['requestedDate'] = params['requestedDate']

                if 'searchBy' in params and 'searchQuery' in params:
                    search_by = params['searchBy']
                    if search_by == 'state':
                        search_by = 'sa.state'
                    if search_by == 'schemaName':
                        search_by = 'ss.name'
                    query_filter = query_filter + " AND " + str(search_by) + " LIKE '%" + str(params['searchQuery']) + "%'"
                    filters_data['searchBy'] = search_by
                    filters_data['searchQuery'] = params['searchQuery']

                if 'sortType' in params:
                    sort_type = params['sortType']

                if 'isHistory' in params:
                    if params['isHistory']:
                        if user_type == 'asesi':
                            query_filter = query_filter + " AND (sa.state IN ('completed', 'rejected', 'cancelled') OR asesi_completed is true)"
                        else:
                            query_filter = query_filter + " AND sa.state IN ('completed', 'rejected', 'cancelled')"
                else:
                    query_filter = query_filter + " AND sa.state IN ('draft', 'confirmed', 'submitted', 'approved', 'rescheduled')"

                if 'sortBy' in params:
                    sort_by = params['sortBy']
                    if sort_by == 'approvedDate':
                        sort_by = 'sa.approved_date'
                    if sort_by == 'requestedDate':
                        sort_by = 'sa.requested_date'
                    if sort_by == 'state':
                        sort_by = 'sa.state'
                    if sort_by == 'schemaName':
                        sort_by = 'ss.name'
                    query_sort = " ORDER BY " + str(sort_by) + " " + sort_type
                    filters_data['sortBy'] = sort_by
                    filters_data['sortType'] = sort_type
                else:
                    query_sort = " ORDER BY sa.id DESC"
            else:
                query_sort = " ORDER BY sa.id DESC"
                query_filter = query_filter + " AND sa.state IN ('draft', 'confirmed', 'submitted', 'approved', 'rescheduled')"

            # FOR PAGINATION
            sql_count = '''SELECT COUNT(*) as total FROM sis_asesmen sa
                LEFT JOIN sis_md_skema_sertifikasi ss ON sa.skema_sertifikasi = ss.id
                LEFT JOIN sis_kontak_partner asesi ON sa.peserta = asesi.id
                LEFT JOIN sis_kontak_partner asesor ON sa.asesor_1 = asesor.id
                WHERE sa.peserta is not null ''' + query_user + query_filter
            print(sql_count)
            self._cr.execute(sql_count)
            for data_count in self._cr.dictfetchall():
                asesmen_count = data_count.get('total')
            total_data = asesmen_count
            total_page = math.ceil(float(total_data)/float(limit))

            pagination_data = {
                'page': int(page),
                'perPage': int(per_page),
                'totalPage': int(total_page),
                'totalData': int(total_data)
            }

            # GET THE DATA
            sql = '''SELECT sa.id as asesmen_id, sa.state as asesmen_status, ss.id as skema_id, ss.name as skema_name,
                sa.requested_date, sa.approved_date, sa.asesi_completed, asesi.name as asesi_name, asesor.name as asesor_name
                FROM sis_asesmen sa
                LEFT JOIN sis_md_skema_sertifikasi ss ON sa.skema_sertifikasi = ss.id
                LEFT JOIN sis_kontak_partner asesi ON sa.peserta = asesi.id
                LEFT JOIN sis_kontak_partner asesor ON sa.asesor_1 = asesor.id
                WHERE sa.peserta is not null ''' + query_user + query_filter + query_sort + query_paging
            print(sql)
            self._cr.execute(sql)
            for data in self._cr.dictfetchall():
                status = data.get('asesmen_status')
                if user_type == 'asesi':
                    if data.get('asesi_completed'):
                        status = 'completed'

                data_interview_temp = {
                    'id': data.get('asesmen_id') or '',
                    'status': status or '',
                    'schema': {
                        'id': data.get('skema_id') or '',
                        'name': data.get('skema_name') or ''
                    },
                    'requestedDate': data.get('requested_date') or '',
                    'approvedDate': data.get('approved_date') or '',
                    'asesiName': data.get('asesi_name') or '',
                    'asesorName': data.get('asesor_name') or ''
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
        #except Exception as err:
        #   return self._general_return(500, str(err))

    @api.model
    def get_form_invoice_pembayaran(self, user_type, user_id, id=None):
        data_asesmen = {}

        if user_type and user_id:
            invalid_user_type = self._is_asesor_or_asesi(user_type)
            if invalid_user_type:
                return invalid_user_type

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    data_asesmen = {
                        'assessmentId': a.id,
                        'invoiceId': a.invoice.id or '',
                        'invoiceNumber': a.invoice.nomor_invoice or '',
                        'invoiceDate': a.invoice.tanggal_tagihan or '',
                        'invoiceStatus': a.invoice.state or '',
                        'asesi': {
                            'id': a.peserta.id or '',
                            'name': a.peserta.name or ''
                        },
                        'institution': {
                            'id': a.institusi.id or '',
                            'name': a.institusi.name or ''
                        },
                        'paymentType': a.tipe_pembayaran or '',
                        'paymentTotal': a.invoice.total_sebelum_pajak or '',
                        'bidangUji': {
                            'id': a.bidang_uji.id or '',
                            'name': a.bidang_uji.name or ''
                        },
                        'skemaSertifikasi': {
                            'id': a.skema_sertifikasi.id or '',
                            'name': a.skema_sertifikasi.name or ''
                        },
                        'tujuanAssessment': {
                            'id': a.tujuan_asesmen2.id or '',
                            'name': a.tujuan_asesmen2.name or ''
                        },
                        'sector': a.sector or ''
                    }
        else:
            return self._general_return(400, 'RPC:Terdapat kesalahan pada data yang dibutuhkan.')

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    @api.model
    def post_pembayaran_callback(self, params=None):
        if 'midtransPayload' in params:
            midtrans = params['midtransPayload']
            invoice_id = midtrans['order_id']

            invoice = self.env['sis.invoice'].search([('id', '=', invoice_id)])
            for inv in invoice:
                if midtrans['status_code'] == '200' and midtrans['fraud_status'] == 'accept' and (midtrans['transaction_status'] == 'capture' or midtrans['transaction_status'] == 'settlement' or midtrans['transaction_status'] == 'success'):
                    inv.write({'state': 'paid'})
                    self._create_invoice_pembayaran(midtrans, 'success')
                    #asesmen = self.env['sis.asesmen'].search([('invoice', '=', inv.id)])
                    #for a in asesmen:
                    #    a.write({'current_asesi_step': 3})
                elif midtrans['status_code'] == '201' and midtrans['transaction_status'] == 'pending':
                    self._create_invoice_pembayaran(midtrans, 'pending')
                elif midtrans['status_code'] == '202' and midtrans['transaction_status'] == 'cancel':
                    inv.write({'state': 'cancelled'})
                    self._create_invoice_pembayaran(midtrans, 'fail')
                else:
                    self._create_invoice_pembayaran(midtrans, 'fail')

        if invoice_id:
            return self.env['sis.asesmen.api']._general_return(200, 'success', invoice_id)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    @api.model
    def cancel_asesmen(self, user_type, user_id, params=None):
        asesmen = ''
        if user_type and user_id:
            invalid_user_type = self._is_asesor_or_asesi(user_type)
            if invalid_user_type:
                return invalid_user_type

            id = params['assessmentId']
            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            for a in asesmen:
                a.write({'state': 'cancelled'})

        if asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success')
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    @api.model
    def etest_callback(self, user_type, user_id, params=None):
        asesmen_id = ''
        if user_type and user_id:
            invalid_user_type = self._is_asesor_or_asesi(user_type)
            if invalid_user_type:
                return invalid_user_type

            peserta_kegiatan_id = params['pesertaKegiatanID']
            asesmen = self.env['sis.asesmen'].search([('kegiatan_peserta', '=', peserta_kegiatan_id)])
            for a in asesmen:
                asesmen_id = a.id

        if asesmen_id:
            return self.env['sis.asesmen.api']._general_return(200, 'success', asesmen_id)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    @api.model
    def get_pic_asesmen(self, user_type, user_id, params=None, pagination=None):
        # try:
        data_interview = []
        filters_data = {}
        asesmen_count = 0
        query_bidang_uji, query_pic, query_filter, query_sort, query_user = '', '', '', '', ''
        sort_type = 'ASC'
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")

        if user_type and user_id:
            # invalid_user_type = self._is_asesor_or_asesi(user_type)
            # if invalid_user_type:
            #     return invalid_user_type
            pic = self.env['sis.kontak.pic_institusi'].search([('id', '=', user_id)])
            if pic:
                for p in pic:
                    pic_institusi = p.institusi.id
                    if p.bidang_uji:
                        ctr = 1
                        for pic_bu in p.bidang_uji:
                            if ctr == 1:
                                query_bidang_uji = ' sa.bidang_uji = ' + str(pic_bu.id)
                            else:
                                query_bidang_uji = query_bidang_uji + ' OR sa.bidang_uji = ' + str(pic_bu.id)
                            ctr = ctr + 1
                    if query_bidang_uji:
                        query_bidang_uji = ' AND (' + str(query_bidang_uji) + ')'
                    query_pic = ' AND sa.institusi = ' + str(pic_institusi) + str(query_bidang_uji)

                # for asesmen search filter and sort
                if params:
                    if 'approvedDate' in params:
                        query_filter = query_filter + " AND sa.approved_date >= '" + str(params['approvedDate']) + "'"
                        filters_data['approvedDate'] = params['approvedDate']

                    if 'requestedDate' in params:
                        query_filter = query_filter + " AND sa.requested_date <= '" + str(params['requestedDate']) + "'"
                        filters_data['requestedDate'] = params['requestedDate']

                    if 'searchBy' in params and 'searchQuery' in params:
                        search_by = params['searchBy']
                        if search_by == 'state':
                            search_by = 'sa.state'
                        if search_by == 'schemaName':
                            search_by = 'ss.name'
                        query_filter = query_filter + " AND " + str(search_by) + " LIKE '%" + str(
                            params['searchQuery']) + "%'"
                        filters_data['searchBy'] = search_by
                        filters_data['searchQuery'] = params['searchQuery']

                    if 'sortType' in params:
                        sort_type = params['sortType']

                    if 'isHistory' in params:
                        if params['isHistory']:
                            if user_type == 'asesi':
                                query_filter = query_filter + " AND (sa.state IN ('completed', 'rejected', 'cancelled') OR asesi_completed is true)"
                            else:
                                query_filter = query_filter + " AND sa.state IN ('completed', 'rejected', 'cancelled')"
                    else:
                        query_filter = query_filter + " AND sa.state IN ('confirmed', 'submitted', 'rescheduled', 'pic_approval', 'rejected', 'cancelled')"

                    if 'sortBy' in params:
                        sort_by = params['sortBy']
                        if sort_by == 'approvedDate':
                            sort_by = 'sa.approved_date'
                        if sort_by == 'requestedDate':
                            sort_by = 'sa.requested_date'
                        if sort_by == 'state':
                            sort_by = 'sa.state'
                        if sort_by == 'schemaName':
                            sort_by = 'ss.name'
                        query_sort = " ORDER BY " + str(sort_by) + " " + sort_type
                        filters_data['sortBy'] = sort_by
                        filters_data['sortType'] = sort_type
                    else:
                        query_sort = " ORDER BY sa.id DESC"
                else:
                    query_sort = " ORDER BY sa.id DESC"
                    query_filter = query_filter + " AND sa.state IN ('confirmed', 'submitted', 'rescheduled', 'pic_approval', 'rejected', 'cancelled')"

                # FOR PAGINATION - not needed yet
                pagination_data = {
                    'page': 0,
                    'perPage': 0,
                    'totalPage': 0,
                    'totalData': 0
                }

                # GET THE DATA
                sql = '''SELECT sa.id as asesmen_id, sa.state as asesmen_status, ss.id as skema_id, ss.name as skema_name,
                            sa.requested_date, sa.approved_date, sa.asesi_completed, asesi.name as asesi_name, asesor.name as asesor_name,
                            sa.tipe_pembayaran, sa.peserta as asesi_id, sa.asesor_1 as asesor_id, sa.bidang_uji as bidang_uji_id,
                            bu.name as bidang_uji_name, sa.tujuan_asesmen2 as tujuan_asesmen_id, ta.name as tujuan_asesmen_name, asesi.nik
                            FROM sis_asesmen sa
                            LEFT JOIN sis_md_skema_sertifikasi ss ON sa.skema_sertifikasi = ss.id
                            LEFT JOIN sis_kontak_partner asesi ON sa.peserta = asesi.id
                            LEFT JOIN sis_kontak_partner asesor ON sa.asesor_1 = asesor.id
                            LEFT JOIN sis_md_bidang_uji bu ON sa.bidang_uji = bu.id
                            LEFT JOIN sis_md_tujuan_asesmen ta ON sa.tujuan_asesmen2 = ta.id
                            WHERE sa.peserta is not null ''' + query_pic + query_filter + query_sort
                self._cr.execute(sql)
                for data in self._cr.dictfetchall():
                    asesmen_status = ''
                    if data.get('asesmen_status') == 'draft':
                        asesmen_status = 'Draft'
                    if data.get('asesmen_status') == 'pic_approval':
                        asesmen_status = 'PIC Approval'
                    if data.get('asesmen_status') == 'submitted':
                        asesmen_status = 'Submitted'
                    if data.get('asesmen_status') == 'confirmed':
                        asesmen_status = 'Confirmed'
                    if data.get('asesmen_status') == 'approved':
                        asesmen_status = 'Approved'
                    if data.get('asesmen_status') == 'rejected':
                        asesmen_status = 'Rejected'
                    if data.get('asesmen_status') == 'rescheduled':
                        asesmen_status = 'Rescheduled'
                    if data.get('asesmen_status') == 'cancelled':
                        asesmen_status = 'Cancelled'
                    if data.get('asesmen_status') == 'completed':
                        asesmen_status = 'Completed'

                    data_interview_temp = {
                        'assessmenId': data.get('asesmen_id') or '',
                        'asesi': {
                            'id': data.get('asesi_id') or '',
                            'name': data.get('asesi_name') or ''
                        },
                        'asesor': {
                            'id': data.get('asesor_id') or '',
                            'name': data.get('asesor_name') or ''
                        },
                        'schema': {
                            'id': data.get('skema_id') or '',
                            'name': data.get('skema_name') or ''
                        },
                        'paymentType': data.get('tipe_pembayaran') or '',
                        'nik': data.get('nik') or '',
                        'status': asesmen_status or '',
                        'schema': {
                            'id': data.get('skema_id') or '',
                            'name': data.get('skema_name') or ''
                        },
                        'requestDate': data.get('requested_date') or '',
                        'bidangUji': {
                            'id': data.get('bidang_uji_id') or '',
                            'name': data.get('bidang_uji_name') or ''
                        },
                        'tujuanAssessment': {
                            'id': data.get('tujuan_asesmen_id') or '',
                            'name': data.get('tujuan_asesmen_name') or ''
                        }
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
        # except Exception as err:
        #   return self._general_return(500, str(err))

    @api.model
    def post_pic_asesmen_approval(self, user_type, user_id, params=None):
        id = params['assessmentId']
        action = params['action']
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        for a in asesmen:
            if action == 'confirm':
                a.write({'state': 'pic_approval'})
            else:
                a.write({'state': 'rejected'})
            a.write({'pic_institusi': user_id})

        if asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success')
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')

    def _create_invoice_pembayaran(self, midtrans, status):
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        link_midtrans = '/payments/' + midtrans['transaction_id']
        masked_card = midtrans['masked_card'] or ''
        approval_code = midtrans['approval_code'] or ''
        bank_response = ''
        acquiring_bank = ''

        if midtrans['bank']:
            acquiring_bank = midtrans['bank']
        else:
            if midtrans['va_numbers']:
                for va in midtrans['va_numbers']:
                    acquiring_bank = va['bank']
                    bank_response = 'va number: ' + str(va['va_number'])
            if midtrans['permata_va_number']:
                acquiring_bank = 'permata'
                bank_response = 'va number: ' + str(midtrans['permata_va_number'])
        temp = {
            'invoice': midtrans['order_id'],
            'total_pembayaran': midtrans['gross_amount'],
            'status': status,
            'keterangan': midtrans['status_message'],
            'tanggal_pembayaran': today,
            'metode_pembayaran': midtrans['payment_type'],
            'transaction_id': midtrans['transaction_id'],
            'status_midtrans': midtrans['status_code'],
            'cc': masked_card,
            'bank_response': bank_response,
            'acquiring_bank': acquiring_bank,
            'approval_code': approval_code,
            'link_midtrans': link_midtrans
        }
        invoice = self.env['sis.invoice.pembayaran'].create(temp)

    ####################################################################################################################
    # CUSTOM FUNCTION - START
    ####################################################################################################################
    def _check_valid_user(self, user_type, user_id, data):
        if user_type == 'asesor':
            if user_id != data.asesor_1.id and user_id != data.asesor_2.id:
                return self._general_return(400, 'invalid asesor')
        else:
            if user_id != data.peserta.id:
                return self._general_return(400, 'invalid asesi')
        return ''

    def _check_valid_asesor(self, user_type, user_id, id=None):
        if user_type == 'asesor':
            if id:
                asesor = self.env['sis.asesmen'].search(
                    [('id', '=', id), ('asesor_1', '=', user_id)]
                )

            if not asesor:
                return self._general_return(400, 'RPC:Data Asesor tidak terdaftar pada kegiatan ini.')
        return ''

    def _check_valid_asesi(self, user_type, user_id, id=None):
        if user_type == 'asesi':
            if id:
                asesi = self.env['sis.asesmen'].search(
                    [('id', '=', id), ('peserta', '=', user_id)]
                )

            if not asesi:
                return self._general_return(400, 'RPC:Data Asesi tidak terdaftar pada asesmen ini.')
        return ''

    def _is_asesor_or_asesi(self, user_type):
        # pic is not needed in current e-assessment flow
        if user_type == 'asesor' or user_type == 'asesi':
            return ''
        return self._general_return(400, 'RPC:Terdapat kesalahan pada tipe user Anda.')

    def _validate_user(self, user_type, user_id, id=None):
        invalid_user_type = self._is_asesor_or_asesi(user_type)
        if invalid_user_type:
            return invalid_user_type

        invalid_asesor = self._check_valid_asesor(user_type, user_id, id)
        if invalid_asesor:
            return invalid_asesor

        invalid_asesi = self._check_valid_asesi(user_type, user_id, id)
        if invalid_asesi:
            return invalid_asesi

        return ''

    def _get_certificate_data(self, schema_id=None, tujuan_asesmen=None, asesmen_id=None):
        data_schema = {}
        day = ''

        if asesmen_id:
            asesmen = self.env['sis.asesmen'].search([('id', '=', asesmen_id)])
            if asesmen:
                for a in asesmen:
                    skema = a.skema_sertifikasi
                    if a.tanggal_uji:
                        day = datetime.strptime(a.tanggal_uji, '%Y-%m-%d')
                        day = day.strftime("%A")
                    data_schema = {
                        'schema': {
                            'id': skema.id or '',
                            'name': str(skema.bidang_uji.name) + ' - Level ' + str(skema.level)
                        },
                        'number': skema.no_schema or '',
                        'tujuanAssessmentId': a.tujuan_asesmen2.id or '',
                        'tuk': {
                            'id': a.tuk.id or '',
                            'name': a.tuk.name or ''
                        },
                        'date': a.tanggal_uji or '',
                        'time': a.waktu_uji or '',
                        'day': day or ''
                    }
        else:
            if schema_id:
                schema = self.env['sis.md.skema_sertifikasi'].search([('id', '=', schema_id)])
                for s in schema:
                    data_schema = {
                        'schema': {
                            'id': s.id or '',
                            'name': str(s.bidang_uji.name) + ' - Level ' + str(s.level)
                        },
                        'number': s.no_schema or '',
                        'tujuanAssessmen': tujuan_asesmen.id or ''
                    }

        return data_schema

    def _get_unit_competency_data(self, schema_id=None, standard=None):
        data_unit_competency = []
        sql = '''SELECT * FROM sis_md_unit_kompetensi WHERE active = %s AND id_schema = %s'''
        self._cr.execute(sql, (True, schema_id))
        for data in self._cr.dictfetchall():
            if standard:
                desc = standard or ''
            else:
                desc = data.get('question') or ''
            data_temp = {
                'id': data.get('id') or '',
                'code': data.get('code') or '',
                'name': data.get('title') or '',
                'desc': desc or ''
            }
            data_unit_competency.append(data_temp)
        return data_unit_competency

    def _get_unit_competency_with_element_data(self, schema_id=None):
        data_unit_competency = []
        sql = '''SELECT * FROM sis_md_unit_kompetensi WHERE active = %s AND id_schema = %s'''
        self._cr.execute(sql, (True, schema_id))
        for data in self._cr.dictfetchall():
            unit_competency_id = data.get('id')
            # data element
            data_element = []
            sql2 = '''SELECT * FROM sis_md_element_uk WHERE active = %s AND id_unit_kompetensi = %s'''
            self._cr.execute(sql2, (True, unit_competency_id))
            for data2 in self._cr.dictfetchall():
                data_temp2 = {
                    'id': data2.get('id') or '',
                    'title': data2.get('name') or '',
                    'file': '',
                    'isCompetent': '',
                    'docName': ''
                }
                data_element.append(data_temp2)

            data_temp = {
                'title': data.get('title') or '',
                'content': data_element
            }
            data_unit_competency.append(data_temp)
        return data_unit_competency

    def _get_asesi_data(self, asesmen_id, form=''):
        data_asesi = {}
        signature_asesi, signature_asesi_date = '', ''
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")

        if asesmen_id:
            asesmen = self.env['sis.asesmen'].search([('id', '=', asesmen_id)])
            for a in asesmen:
                current_step = int(a.current_asesi_step) + 1
                if form == '2a':
                    signature_asesi = a.signature_asesi_2a
                    signature_asesi_date = a.signature_asesi_2a_date
                elif form == '2b':
                    signature_asesi = a.signature_asesi_2b
                    signature_asesi_date = a.signature_asesi_2b_date
                elif form == '3a':
                    signature_asesi = a.signature_asesi_3a
                    signature_asesi_date = a.signature_asesi_3a_date
                elif form == '3b':
                    signature_asesi = a.signature_asesi_3b
                    signature_asesi_date = a.signature_asesi_3b_date
                elif form == '4':
                    signature_asesi = a.signature_asesi_4
                    signature_asesi_date = a.signature_asesi_4_date
                elif form == '5a':
                    signature_asesi = a.signature_asesi_5a
                    signature_asesi_date = a.signature_asesi_5a_date
                elif form == '5b':
                    signature_asesi = a.signature_asesi_5b
                    signature_asesi_date = a.signature_asesi_5b_date
                elif form == '6a':
                    signature_asesi = a.signature_asesi_6a
                    signature_asesi_date = a.signature_asesi_6a_date
                elif form == '6c':
                    signature_asesi = a.signature_asesi_6c
                    signature_asesi_date = a.signature_asesi_6c_date

                data_asesi = {
                    'signDate': signature_asesi_date,
                    'name': a.peserta.name or '',
                    'signUrl': signature_asesi or ''
                }

        return data_asesi

    def _get_asesor_data(self, asesmen_id, form='', recommendation=''):
        data_asesor = {}
        signature_asesor, signature_asesor_date = '', ''
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")

        if asesmen_id:
            asesmen = self.env['sis.asesmen'].search([('id', '=', asesmen_id)])
            for a in asesmen:
                current_step = int(a.current_asesor_step) + 1
                if form == '2b':
                    signature_asesor = a.signature_asesor_2b
                    signature_asesor_date = a.signature_asesor_2b_date
                elif form == '3A':
                    signature_asesor = a.signature_asesor_3a
                    signature_asesor_date = a.signature_asesor_3a_date
                elif form == '3b':
                    signature_asesor = a.signature_asesor_3b
                    signature_asesor_date = a.signature_asesor_3b_date
                elif form == '4':
                    signature_asesor = a.signature_asesor_4
                    signature_asesor_date = a.signature_asesor_4_date
                elif form == '5a':
                    signature_asesor = a.signature_asesor_5a
                    signature_asesor_date = a.signature_asesor_5a_date
                elif form == '5b':
                    signature_asesor = a.signature_asesor_5b
                    signature_asesor_date = a.signature_asesor_5b_date
                elif form == '6a':
                    signature_asesor = a.signature_asesor_6a
                    signature_asesor_date = a.signature_asesor_6a_date
                elif form == '7':
                    signature_asesor = a.signature_asesor_7
                    signature_asesor_date = a.signature_asesor_7_date

                data_asesor = {
                    'signDate': signature_asesor_date,
                    'name': a.asesor_1.name or '',
                    'signUrl': signature_asesor or '',
                    'recommendation': recommendation or a.asesor_recommendation or False,
                    'comment': a.asesor_note_4a or ''
                }

        return data_asesor

    def _get_etest_total(self, peserta, kegiatan, skema_sertifikasi):
        hasil_uji = self.env['sis.test.hasil_uji'].search([
            ('peserta_uji', '=', peserta), ('kegiatan', '=', kegiatan),
            ('skema_sertifikasi', '=', skema_sertifikasi)
        ])
        total_question, total_correct = 0, 0
        is_hu_competent = False
        for hu in hasil_uji:
            is_etest_completed = True
            if hu.state == 'competent':
                is_hu_competent = True
            hasil_uji_jawaban = self.env['sis.test.hasil_uji_jawaban'].search([('hasil_uji', '=', hu.id)])
            for huj in hasil_uji_jawaban:
                total_question = total_question + 1
                if huj.correct:
                    total_correct = total_correct + 1
        return total_question, total_correct, is_hu_competent

    def _general_return(self, code=200, message='', data=[], meta={}):
        return {
            'code': code,
            'message': message,
            'data': data,
            'meta': meta
        }

    def _mapping_local_month(self, local_date):
        local_date = str(local_date).replace("January", "Januari")
        local_date = str(local_date).replace("February", "Februari")
        local_date = str(local_date).replace("March", "Maret")
        local_date = str(local_date).replace("May", "Mei")
        local_date = str(local_date).replace("June", "Juni")
        local_date = str(local_date).replace("July", "Juli")
        local_date = str(local_date).replace("August", "Agustus")
        local_date = str(local_date).replace("October", "Oktober")
        local_date = str(local_date).replace("December", "Desember")
        return local_date

    @staticmethod
    def get_string_day(my_date):
        if my_date:
            int_day = my_date.weekday()
            days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"]
            return days[int_day]
        return ''
    ####################################################################################################################
    # CUSTOM FUNCTION - END
    ####################################################################################################################

