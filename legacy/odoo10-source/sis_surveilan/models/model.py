# -*- coding: utf-8 -*-

from odoo import models, fields, api, _
from datetime import datetime, timedelta
import math

class Esurveilan(models.Model):
    _name = 'sis.esurveilan'
    _inherit = 'mail.thread'
    _description = 'E-Surveilan'

    name = fields.Char(string="Nama", compute="_get_name", track_visibility='onchange')
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", track_visibility='onchange')
    peserta = fields.Many2one('sis.kontak.partner', string="Peserta", track_visibility='onchange')
    nama_peserta = fields.Char(related='peserta.name', string="Nama Peserta", readonly=True, store=True, track_visibility='onchange')
    category = fields.Selection(related='peserta.category', string="Kategori", readonly=True, store=True)
    institusi = fields.Many2one('sis.kontak.institusi', related='peserta.institusi', string="Institusi", readonly=True, store=True)
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange')
    sertifikat = fields.Many2one('sis.test.sertifikat', string="Sertifikat", track_visibility='onchange')
    certificate_number = fields.Char(string="Nomor Sertifikat", compute="_get_certificate_number", readonly=True, store=True, track_visibility='onchange')
    certificate_file = fields.Char(string="File Sertifikat", track_visibility='onchange')
    certificate_publisher = fields.Char(string="Penerbit Sertifikat", track_visibility='onchange')
    tanggal_permohonan = fields.Date(string='Tanggal Permohonan', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    surveilan_test_price = fields.Float(string='Biaya Uji', track_visibility='onchange')

    #bukti dukung
    surveilan_support_evidence = fields.One2many('sis.esurveilan.support_evidence', 'esurveilan_id', string="E-Surveilan Support Evidence")

    #pembayaran
    pembayaran_detail = fields.One2many('sis.esurveilan.pembayaran', 'esurveilan_id', string="Pembayaran")
    state = fields.Selection([
        ('draft', 'Draft'),
        ('onProcess', 'Sedang Diproses'),
        ('completed', 'Selesai'),
        ('cancelled', 'Dibatalkan'),
        ('rejected', 'Ditolak')
    ], string="Status", readonly=False, copy=False, default='draft', track_visibility='onchange')
    status_pembayaran = fields.Selection([('unpaid', 'Belum Bayar'), ('paid', 'Terbayarkan'), ('fail', 'Dibatalkan')], string="Status Pembayaran", track_visibility='onchange', required=True, default='unpaid')

    #jawaban peserta
    surveilan_test = fields.One2many('sis.esurveilan.test', 'esurveilan_id', string="E-Surveilan Test")
    surveilan_result = fields.One2many('sis.esurveilan.result', 'esurveilan_id', string="E-Surveilan Test Result")

    #flag
    is_personal_info_completed = fields.Boolean(string='Personal Info', track_visibility='onchange')
    is_surveilan_info_completed = fields.Boolean(string='Surveilan Info', track_visibility='onchange')
    is_self_assessment_completed = fields.Boolean(string='Self Assessment', track_visibility='onchange')
    is_booking_completed = fields.Boolean(string='Booking', track_visibility='onchange')

    @api.depends('peserta', 'bidang_uji', 'skema_sertifikasi')
    def _get_name(self):
        for r in self:
            r.name = (r.peserta.name or "") + ' - ' + (r.skema_sertifikasi.name or "")

    @api.depends('sertifikat')
    def _get_certificate_number(self):
        for r in self:
            r.certificate_number = r.sertifikat.code

    @api.depends('peserta', 'bidang_uji', 'skema_sertifikasi')
    def _get_name(self):
        for r in self:
            r.name = (r.peserta.name or "") + (r.bidang_uji.name or "") + (r.skema_sertifikasi.name or "")


    def view_invoice(self):
        domain = [('surveilan_id', '=', self.id)]
        return {
            'name': _('Konfirmasi Pembayaran'),
            'domain': domain,
            'res_model': 'sis.invoice',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'limit': 80,
            'context': "{'default_invoice': '%s'}" % self.id
        }

    @api.onchange('status_pembayaran')
    def change_state(self):
        if self.status_pembayaran == 'paid':
            self.state = 'submitted'
        elif self.status_pembayaran == 'fail':
            self.state = 'waiting_payment'

    def set_to_cancel(self):
        self.state = 'cancelled'

    def set_to_draft(self):
        self.state = 'draft'

class EsurveilanTest(models.Model):
    _name = 'sis.esurveilan.test'
    _inherit = 'mail.thread'
    _description = 'E-Surveilan Test'

    esurveilan_id = fields.Many2one('sis.esurveilan')
    id_surveilan_assessment_category = fields.Many2one('sis.md.surveilan.assessment_category', string="Kategori Asesmen", track_visibility='onchange')
    id_assessment_question = fields.Many2one('sis.md.surveilan.assessment_question', string="Pertanyaan Surveilan", track_visibility='onchange')
    id_assessment_question_sub = fields.Many2one('sis.md.surveilan.assessment_question_sub', string="Sub Pertanyaan Surveilan", track_visibility='onchange')
    type = fields.Selection(related="id_assessment_question_sub.type", store=True, string='Tipe Pertanyaan')
    jawaban = fields.Char(string='Jawaban')

    @api.onchange('id_surveilan_assessment_category')
    def _get_domain_id_assessment_question(self):
        self.id_assessment_question = False
        self.id_assessment_question_sub = False
        if self.id_surveilan_assessment_category:
            list_id_assessment_question = self.env['sis.md.surveilan.assessment_question'].search([('id_surveilan_assessment_category','=',self.id_surveilan_assessment_category.id)])
            id_assessment_question_domain = [('id', 'in', list_id_assessment_question.ids)]
            domain = {'id_surveilan_assessment_category': id_assessment_question_domain}
            return {'domain': domain}
        else:
            domain = {'id_surveilan_assessment_category': []}
            return {'domain': domain}

    @api.onchange('id_assessment_question')
    def _get_domain_id_assessment_question_sub(self):
        self.id_assessment_question_sub = False
        if self.id_assessment_question:
            list_id_assessment_question_sub = self.env['sis.md.surveilan.assessment_question_sub'].search([('id_assessment_question', '=', self.id_assessment_question.id)])
            id_assessment_question_sub_domain = [('id', 'in', list_id_assessment_question_sub.ids)]
            domain = {'id_assessment_question': id_assessment_question_sub_domain}
            return {'domain': domain}
        else:
            domain = {'id_assessment_question': []}
            return {'domain': domain}

class EsurveilanResult(models.Model):
    _name = 'sis.esurveilan.result'
    _inherit = 'mail.thread'
    _description = 'E-Surveilan Test Result'

    esurveilan_id = fields.Many2one('sis.esurveilan')
    id_surveilan_assessment_category = fields.Many2one('sis.md.surveilan.assessment_category', string="Kategori Asesmen", track_visibility='onchange')
    id_assessment_question = fields.Many2one('sis.md.surveilan.assessment_question', string="Pertanyaan Surveilan", track_visibility='onchange')
    jawaban = fields.Char(string='Jawaban')

class EsurveilanPembayaran(models.Model):
    _name = 'sis.esurveilan.pembayaran'
    _inherit = 'mail.thread'
    _description = 'E-Surveilan Pembayaran'

    esurveilan_id = fields.Many2one('sis.esurveilan')
    nama_bank = fields.Char(string="Nama Bank")
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', related='esurveilan_id.skema_sertifikasi', store=True, string="Skema Sertifikasi", ondelete='restrict', readonly=True)
    biaya_sertifikasi = fields.Integer('Biaya Sertifikasi')
    tipe_pembayaran = fields.Selection([('pribadi', 'Pribadi'), ('perusahaan', 'Perusahaan')], string="Tipe Pembayaran", track_visibility='onchange')
    tanggal_pembayaran = fields.Datetime('Tanggal Pembayaran')
    status_pembayaran = fields.Selection([('unpaid', 'Belum Bayar'), ('paid', 'Terbayarkan'), ('fail', 'Dibatalkan')], string="Status Pembayaran", track_visibility='onchange')
    invoice_id = fields.Many2one('sis.invoice', string='ID Invoice')
    payment_category = fields.Many2one('sis.md.payment_category')
    payment_method = fields.Many2one('sis.md.payment')
    va_number = fields.Char('Nomor VA')
    transaction_id = fields.Char(string="Transaction ID")

    @api.onchange('payment_category')
    def _get_domain_id_assessment_question(self):
        self.payment_category = False
        if self.payment_category:
            list_payment = self.env['sis.md.payment'].search([('id_surveilan_assessment_category', '=', self.payment_category.id)])
            id_list_payment = [('id', 'in', list_payment.ids)]
            domain = {'list_payment': id_list_payment}
            return {'domain': domain}
        else:
            domain = {'list_payment': []}
            return {'domain': domain}

    def view_invoice_pembayaran(self):
        domain = [('surveilan_bayar_id', '=', self.id)]
        return {
            'name': _('Invoice'),
            'domain': domain,
            'res_model': 'sis.invoice',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'limit': 80,
            'context': "{'default_invoice': '%s'}" % self.id
        }

    def create_invoice(self):
        vals = {'bidang_uji': self.esurveilan_id.skema_sertifikasi.bidang_uji.id,
                'skema_pajak': False,
                'tanggal_tagihan': datetime.now(),
                'peserta_invoices': [[0, False, {'peserta': self.esurveilan_id.peserta.id}]],
                'tanggal_jatuh_tempo': datetime.now() + timedelta(hours=7),
                'category': 'cus',
                'rincian_invoices': [[0, False, {'biaya_per_batch': False,
                                                 'jumlah_pesanan': 1,
                                                 'harga_satuan': self.biaya_sertifikasi,
                                                 'skema_sertifikasi': self.skema_sertifikasi.id,
                                                 'keterangan': False}]],
                'total_sebelum_pajak': math.ceil(self.biaya_sertifikasi),
                'diskon': 0,
                'ditagihkan_berdasarkan': 'bidang',
                'reason': 'coba tebak',
                'pembayaran_invoices': [[0, False, {'status': 'success',
                                                    'metode_pembayaran': False,
                                                    'cc': False,
                                                    'bank_response': False,
                                                    'currency_id': 1,
                                                    'keterangan': False,
                                                    'link_midtrans': False,
                                                    'approval_code': False,
                                                    'tanggal_pembayaran': datetime.now(),
                                                    'status_midtrans': False,
                                                    'total_pembayaran': self.biaya_sertifikasi,
                                                    'acquiring_bank': False,
                                                    'transaction_id': False}]],
                'tipe_pembayaran': 'pribadi',
                'skema_sertifikasi': self.skema_sertifikasi.id,
                'surveilan_id': self.esurveilan_id.id,
                'surveilan_bayar_id': self.id
                }

        inv = self.env['sis.invoice'].create(vals)
        self.invoice_id = inv.id
        return True

    def set_to_updaid(self):
        self.esurveilan_id.status_pembayaran = 'unpaid'
        self.status_pembayaran = 'unpaid'

    def set_to_paid(self):
        self.esurveilan_id.status_pembayaran = 'paid'
        self.status_pembayaran = 'paid'

    def set_to_fail(self):
        self.esurveilan_id.status_pembayaran = 'fail'
        self.status_pembayaran = 'fail'

class EsurveilanSupportEvidence(models.Model):
    _name = 'sis.esurveilan.support_evidence'
    _inherit = 'mail.thread'
    _description = 'E-Surveilan Bukti Pendukung'

    esurveilan_id = fields.Many2one('sis.esurveilan')
    event_name = fields.Char(string="Nama Event")
    event_date = fields.Date(string="Tanggal Event")
    event_organizer = fields.Char(string="Penyelenggara Event")
    event_speaker = fields.Char(string="Pembicara")
    event_supporting_evidence = fields.Char(string="Bukti Pendukung")

### INHERIT SECTION
class Invoice(models.Model):
    _inherit = 'sis.invoice'

    surveilan_id = fields.Many2one('sis.esurveilan', string="ID Surveilan")
    surveilan_bayar_id = fields.Many2one('sis.esurveilan.pembayaran', string="ID Pembayaran Surveilan")

class Sertifikat(models.Model):
    _inherit = 'sis.test.sertifikat'

    surveilan = fields.Many2one('sis.esurveilan', string="Surveilan")













