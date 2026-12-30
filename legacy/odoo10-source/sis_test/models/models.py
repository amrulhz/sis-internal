# -*- coding: utf-8 -*-
import datetime
from odoo import models, fields, api
from odoo import exceptions
from odoo.tools import DEFAULT_SERVER_DATETIME_FORMAT
from odoo.exceptions import ValidationError, UserError
from dateutil.relativedelta import relativedelta
import logging
_logger = logging.getLogger(__name__)
from odoo.osv import osv
from odoo.tools.translate import _
import qrcode
import base64
from io import BytesIO
import hashlib
import string

class HasilUji(models.Model):
    _name = 'sis.test.hasil_uji'
    _inherit = 'mail.thread'
    _rec_name = 'peserta_uji'
    _description = 'Hasil Uji'

    score = fields.Float(string='Nilai Hasil Uji', readonly=False, store=True, track_visibility='onchange')
    total_correct = fields.Float(string='Jawaban Benar', readonly=False, store=True, track_visibility='onchange')
    total_wrong = fields.Float(string='Jawaban Salah', readonly=False, store=True, track_visibility='onchange')
    start_time = fields.Datetime(string='Mulai Ujian', required=False, track_visibility='onchange')
    end_time = fields.Datetime(string='Selesai Ujian', required=False, track_visibility='onchange')
    state = fields.Selection([
        ('absen', 'Absen'),
        ('rescheduled', 'Dijadwalkan Ulang'),
        ('not_continued', 'Tidak Dilanjutkan'),
        ('abort', 'Gugur'),
        ('not_competent', 'Belum Kompeten'),
        ('competent', 'Kompeten')
    ], string="Status", readonly=False, copy=False, store=True, compute="_get_state", track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    is_approved = fields.Boolean(string='Sudah disetujui?', required=True, default=True, track_visibility='onchange', help="Sudah disetujui oleh Komite Sertifikasi?", index=True)
    keterangan = fields.Text(string="Keterangan", ondelete='restrict', track_visibility='onchange')

    peserta_uji = fields.Many2one('sis.kontak.partner', string="Peserta Uji", ondelete='restrict', track_visibility='onchange', index=True)
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", readonly=True, store=True, compute="_get_detail_peserta", index=True)
    nama_peserta_uji = fields.Char(string="Nama Peserta Uji", readonly=True, store=True, compute="_get_detail_peserta", track_visibility='onchange')
    asesor1 = fields.Many2one('sis.kontak.partner', string="Asesor 1", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    asesor2 = fields.Many2one('sis.kontak.partner', string="Asesor 2", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    peninjau = fields.Many2one('sis.kontak.partner', string="Peninjau", ondelete='restrict', track_visibility='onchange', domain="[('category','=','asesor')]")
    kegiatan = fields.Many2one('sis.kegiatan', string="Kegiatan Uji", ondelete='restrict', track_visibility='onchange', index=True)
    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", ondelete='restrict', track_visibility='onchange', index=True)
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange', index=True)
    priority = fields.Integer(string="Prioritas Skema Sertifikasi", readonly=True, store=True, compute="_get_priority", track_visibility='onchange')
    
    hasil_uji_jawaban = fields.One2many('sis.test.hasil_uji_jawaban', 'hasil_uji', string="Jawaban Peserta Uji", track_visibility='onchange')
    assessment = fields.Many2one('sis.assessment', string="Assessment", track_visibility='onchange')
    is_fast_track = fields.Boolean(string='Fast Track?', default=False, track_visibility='onchange')
    bidang_uji_code = fields.Char(string='Bidang Uji Code', readonly=True, store=True, compute='_get_bidang_uji_code')

    # Untuk keperluan FE, halaman "Data Hasil Uji"
    nama_kegiatan = fields.Char(string="FE - Kegiatan", readonly=True, store=True, compute="_get_detail_kegiatan")
    nama_skema_sertifikasi = fields.Char(string="FE - Skema Sertifikasi", readonly=True, store=True, compute="_get_detail_kegiatan")
    nia_peserta_uji = fields.Char(string="FE - NIA Peserta Uji", readonly=True, store=True, compute="_get_detail_peserta", track_visibility='onchange')

    qr_code = fields.Binary("QR Code", attachment=True, store=True)
    hash = fields.Char(string="Hash", store=True)
    standard_score = fields.Float(string='Standard Nilai', readonly=True, store=True, compute="_get_state", track_visibility='onchange')
    standard_score_config = fields.Many2one('sis.bs.score', string="Standard Score Config", compute="_get_state", readonly=True, store=True, track_visibility='onchange')
    is_show = fields.Boolean(string='Tampilkan Hasil Uji', store=True, default=False, compute="_get_state", track_visibility='onchange')
    hasil_uji_feedback = fields.One2many('sis.test.feedback', 'hasil_uji', string="Feedback Peserta", track_visibility='onchange')

    _sql_constraints = [
        ('kegiatan_peserta_uji_unique', 'unique (kegiatan, peserta_uji)', 'Data Hasil Uji dengan Nomor Induk Asesi (NIA) dan Kegiatan yang sama sudah ada!')
    ]

    def generate_hash(self):
        id = str(self.id)
        self.hash = hashlib.md5(id).hexdigest()[:16]

    def generate_qr_code(self):
        qr = qrcode.QRCode(
            version=1,
            error_correction=qrcode.constants.ERROR_CORRECT_L,
            box_size=10,
            border=4,
        )
        url_temp = self.env['ir.config_parameter'].sudo().get_param('sis_test.hasil_uji.default_qr_code_url')
        url = string.replace(url_temp, 'hash_value', self.hash)
        qr.add_data(url)
        qr.make(fit=True)
        img = qr.make_image()
        temp = BytesIO()
        img.save(temp, format="PNG")
        qr_image = base64.b64encode(temp.getvalue())
        self.qr_code = qr_image

    @api.depends('peserta_uji', 'skema_sertifikasi', 'kegiatan')
    def _get_asesor(self):
        for r in self:
            peserta = self.env['sis.kegiatan.peserta'].search(
                [('peserta', '=', r.peserta_uji.id), ('kegiatan', '=', r.kegiatan.id),
                ('skema', '=', r.skema_sertifikasi.id)])
            for p in peserta:
                r.asesor1 = p.asesor_1.id or None
                r.asesor2 = p.asesor_2.id or None
                r.peninjau = p.peninjau.id or None

    @api.depends('peserta_uji')
    def _get_detail_peserta(self):
        for r in self:
            nama_peserta_uji = r.peserta_uji.name
            r.nama_peserta_uji = nama_peserta_uji
            r.institusi = r.peserta_uji.institusi
            r.nia_peserta_uji = r.peserta_uji.nia
    
    @api.depends('score', 'skema_sertifikasi')
    def _get_state(self):
        for r in self:
            special_scheme = False
            standard_score = 66
            institusi_standard_score = skema_standard_score = 0
            tanggal_uji = r.kegiatan.tanggal_uji
            config_id = ''

            if not r.state:
                r.is_show = False
                if r.skema_uji:
                    sql_score = '''SELECT * FROM sis_bs_score 
                        WHERE skema_uji = ''' + str(r.skema_uji.id) + ''' AND state = 'approved'
                        AND (institusi = ''' + str(r.peserta_uji.institusi.id) + ''' OR institusi is null)
                        AND tanggal_mulai <= \'''' + str(tanggal_uji) + '''\' AND tanggal_berakhir >= \'''' + str(tanggal_uji) + '''\'
                        ORDER BY institusi
                        LIMIT 1
                    '''
                    self._cr.execute(sql_score)
                    for data in self._cr.dictfetchall():
                        # get institusi standard score
                        institusi_standard_score = data.get('standard_score') or 0
                        standard_score = data.get('standard_score') or 0
                        config_id = data.get('id')
                        r.is_show = data.get('is_show')
                        print(data.get('is_show'))
                        print(r.is_show)

                    # jika standard nilai institusi tidak ditemukan, gunakan standard score skema uji
                    if institusi_standard_score == 0:
                        skema_standard_score = r.skema_uji.standard_score or 0
                        standard_score = r.skema_uji.standard_score or 0

                # special scheme
                if r.skema_sertifikasi.bidang_uji.name == 'Treasury Dealer' or \
                r.skema_sertifikasi.name == 'Kepatuhan Perbankan - Executive' or \
                r.skema_sertifikasi.name == 'Kepatuhan Perbankan - Executive Syariah':
                    special_scheme = True
                    # jika special scheme dan standard score institusi dan skema tidak di temukan, gunakan default hardcode
                    if institusi_standard_score == 0 and skema_standard_score == 0:
                        standard_score = 67

                r.standard_score = standard_score
                r.standard_score_config = config_id
                
                if r.score == 0.1:
                    r.state = 'absen'
                elif r.score == 0.2:
                    r.state = 'not_continued'
                elif r.score == 0.3:
                    r.state = 'abort'
                elif r.score == 0.5:
                    r.state = 'rescheduled'
                elif special_scheme == True and r.score >= standard_score:  # 67
                    r.state = 'competent'                           
                elif special_scheme == False and r.score >= standard_score:  # 66
                    r.state = 'competent'
                else:
                    r.state = 'not_competent'

    @api.depends('skema_sertifikasi')
    def _get_priority(self):
        for r in self:
            r.priority = r.skema_sertifikasi.priority

    @api.depends('kegiatan', 'skema_sertifikasi')
    def _get_detail_kegiatan(self):
        for r in self:
            r.nama_kegiatan = r.kegiatan.name
            r.nama_skema_sertifikasi = r.skema_sertifikasi.name

    # @api.depends('kegiatan', 'peserta_uji', 'skema_sertifikasi')
    # def _get_fast_track(self):
    #     for r in self:
    #         peserta = self.env['sis.kegiatan.peserta'].search([
    #             ('kegiatan', '=', r.kegiatan.id), ('peserta', '=', r.peserta_uji.id), ('skema', '=', r.skema_sertifikasi.id)
    #         ])
    #         if peserta:
    #             for p in peserta:
    #                 r.is_fast_track = p.is_fast_track

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji_code(self):
        for r in self:
            r.bidang_uji_code = r.skema_sertifikasi.bidang_uji.code

    @api.constrains('kegiatan', 'peserta_uji')
    def _check_peserta_uji_in_kegiatan(self):
        for r in self:
            pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', r.kegiatan.id), ('peserta', '=', r.peserta_uji.id)])
            if not pesertas:
                raise ValidationError("Peserta dengan NIA: " + r.nia_peserta_uji + ", tidak ditemukan pada Kegiatan: " + r.kegiatan.name)

    @api.constrains('kegiatan', 'peserta_uji')
    def _check_skema_sertifikasi(self):
        for r in self:
            kegiatan_peserta = kegiatan_skema = kegiatan_skema_name = ''
            test_skema = r.skema_sertifikasi.id
            test_peserta = r.nama_peserta_uji

            pesertas = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', r.kegiatan.id), ('peserta', '=', r.peserta_uji.id)])
            if pesertas is not None:
                kegiatan_peserta = pesertas[0].nama_peserta
                kegiatan_skema = pesertas[0].skema_sertifikasi_id
                kegiatan_skema_name = pesertas[0].skema.name

            if test_skema != kegiatan_skema:
                raise ValidationError("Peserta dengan NIA: " + r.nia_peserta_uji + ", tidak sesuai data skema sertifikasinya: " + kegiatan_skema_name)

            if test_peserta.strip() != kegiatan_peserta.strip():
                raise ValidationError("Peserta dengan NIA: " + r.nia_peserta_uji + ", tidak sesuai data namanya: " + kegiatan_peserta)

    @api.model
    def create(self, vals):
        res = super(HasilUji, self).create(vals)
        #create sertificate disabled dulu 
        # try:
        #     if res.state == 'competent':
        #         self.env['sis.test.api'].generate_sertifikat(res, res.peserta_uji.id)
        # except Exception as e:
        #     _logger.debug(e)
        #     pass

        #create transkrip nilai
        try:
            transkrip_nilai_params = self.create_params_transkrip_nilai(res)
            transkrip_nilai_params['detail_hasil_uji_kompetensi'] = self.create_params_transkrip_nilai_unit_kompetensi(res)
            transkrip_nilai_params['detail_hasil_jenis_soal'] = self.create_params_transkrip_nilai_jenis_soal(res)

            self.env['sis.test.transkrip_nilai'].sudo().create(transkrip_nilai_params)
        except Exception as e:
            _logger.debug(e)
            pass

        res.generate_hash()
        res.generate_qr_code()

        return res

    def test_create(self):
        vals = {
            'is_approved': True,
            'start_time': '2021-06-10 09:16:28',
            'total_wrong': 2,
            'kegiatan': 5,
            'peserta_uji': 7,
            'state': 'competent',
            'score': 80,
            'total_correct': 8,
            'skema_sertifikasi': 9,
            'active': True,
            'keterangan': False,
            'hasil_uji_jawaban': [
                [0, False, {'soal': 1, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 2, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 10, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 11, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 12, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 13, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 14, 'correct': False, 'jawaban': False}],
                [0, False, {'soal': 15, 'correct': True, 'jawaban': False}],
                [0, False, {'soal': 16, 'correct': False, 'jawaban': False}],
                [0, False, {'soal': 17, 'correct': True, 'jawaban': False}]],
            }
        self.create(vals)

    @api.model
    def create_params_transkrip_nilai(self, hasil_uji):
        pertanyaans = hasil_uji.hasil_uji_jawaban
        jumlah_soal = 0
        jawaban_benar = 0
        for pertanyaan in pertanyaans:
            jumlah_soal += 1.0
            if pertanyaan.correct:
                jawaban_benar += 1.0
            else:
                jawaban_benar += 0.0

        overall_score = (jawaban_benar/jumlah_soal)
        overall_score = overall_score * 100
        overall_score = round(overall_score, 2)

        used_matrix = self.env['sis.test.transkrip_nilai_matrix'].sudo().search([('state', '=', 'approved')])
        predikat = self.env['sis.test.transkrip_nilai_matrix_predikat'].sudo().search(
            [
                ('range_score_high', '<=', overall_score),
                ('range_score_low', '>=', overall_score),
                ('matrix_id', '=', used_matrix.id)
            ],
            limit=1
        )

        params_dict = {
            'hasil_uji': hasil_uji.id,
            'overall_score': overall_score,
            'predikat': predikat.predikat
        }

        return params_dict

    @api.model
    def create_params_transkrip_nilai_unit_kompetensi(self, hasil_uji):
        pertanyaans = hasil_uji.hasil_uji_jawaban

        dict_by_unit_kompetensi = []
        dict_transkrip_unit_kompetensi = []
        for pertanyaan in pertanyaans:
            unit_kompetensi_id = pertanyaan.soal.unit_kompetensi.id
            if pertanyaan.correct:
                jawaban_benar = 1.0
            else:
                jawaban_benar = 0.0
            if dict_by_unit_kompetensi != []:
                not_found_in_dict = True
                for dict in dict_by_unit_kompetensi:
                    if dict.get('unit_kompetensi_id') == unit_kompetensi_id:
                        dict['jumlah_soal'] += 1.0
                        dict['jawaban_benar'] += jawaban_benar
                        not_found_in_dict = False
                        continue
            else:
                not_found_in_dict = True

            if not_found_in_dict:
                dict_by_unit_kompetensi.append({
                    'unit_kompetensi_id': unit_kompetensi_id,
                    'jumlah_soal': 1.0,
                    'jawaban_benar': jawaban_benar
                })

        if dict_by_unit_kompetensi != []:
            for dict in dict_by_unit_kompetensi:
                score = round((dict.get('jawaban_benar') / dict.get('jumlah_soal')) * 100, 2)
                used_matrix = self.env['sis.test.transkrip_nilai_matrix'].sudo().search([('state','=','approved')])
                grade = self.env['sis.test.transkrip_nilai_matrix_grade'].sudo().search(
                    [
                        ('range_score_high', '<=', score),
                        ('range_score_low', '>=', score),
                        ('matrix_id','=', used_matrix.id)
                    ],
                    limit=1
                )

                dict_transkrip_unit_kompetensi.append(
                    [
                        0, 0, {
                            'unit_kompetensi': dict.get('unit_kompetensi_id'),
                            'score': score,
                            'grade': grade.grade
                        }
                    ]
                )

        return dict_transkrip_unit_kompetensi

    @api.model
    def create_params_transkrip_nilai_jenis_soal(self, hasil_uji):
        pertanyaans = hasil_uji.hasil_uji_jawaban

        dict_by_jenis_soal = []
        dict_transkrip_jenis_soal = []
        for pertanyaan in pertanyaans:
            jenis_soal_id = pertanyaan.soal.jenis_soal.id
            if pertanyaan.correct:
                jawaban_benar = 1.0
            else:
                jawaban_benar = 0.0

            if dict_by_jenis_soal != []:
                not_found_in_dict = True
                for dict in dict_by_jenis_soal:
                    if dict.get('jenis_soal_id') == jenis_soal_id:
                        dict['jumlah_soal'] += 1.0
                        dict['jawaban_benar'] += jawaban_benar
                        not_found_in_dict = False
                        continue
            else:
                not_found_in_dict = True

            if not_found_in_dict:
                dict_by_jenis_soal.append({
                    'jenis_soal_id': jenis_soal_id,
                    'jumlah_soal': 1.0,
                    'jawaban_benar': jawaban_benar
                })

        if dict_by_jenis_soal != []:
            for dict in dict_by_jenis_soal:
                score = round(dict.get('jawaban_benar') / dict.get('jumlah_soal') * 100, 2)
                used_matrix = self.env['sis.test.transkrip_nilai_matrix'].sudo().search([('state', '=', 'approved')])
                grade = self.env['sis.test.transkrip_nilai_matrix_grade'].sudo().search(
                    [
                        ('range_score_high', '<=', score),
                        ('range_score_low', '>=', score),
                        ('matrix_id', '=', used_matrix.id)
                    ],
                    limit=1
                )

                dict_transkrip_jenis_soal.append(
                    [
                        0, 0, {
                        'jenis_soal': dict.get('jenis_soal_id'),
                        'score': score,
                        'grade': grade.grade
                        }
                    ]
                )

        return dict_transkrip_jenis_soal

class HasilUjiJawaban(models.Model):
    _name = 'sis.test.hasil_uji_jawaban'
    _inherit = 'mail.thread'
    _rec_name = 'soal'
    _description = 'Hasil Uji Jawaban'

    soal = fields.Many2one('sis.bs.pertanyaan', readonly=True, string="Pertanyaan", ondelete='restrict', track_visibility='onchange')
    jawaban = fields.Many2one('sis.bs.opsi_jawaban', readonly=True, string="Jawaban", ondelete='restrict', track_visibility='onchange')
    correct = fields.Boolean(string='Jawaban Benar?', default=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    hasil_uji = fields.Many2one('sis.test.hasil_uji', string="Hasil Uji", ondelete='restrict', track_visibility='onchange', index=True)

class Sertifikat(models.Model):
    _name = 'sis.test.sertifikat'
    _inherit = 'mail.thread'
    _rec_name = 'code'
    _description = 'Sertifikat'

    #code = fields.Char(string='Nomor Sertifikat', readonly=True, store=True, compute='_get_certificate_code', track_visibility='onchange')
    code = fields.Char(string='Nomor Sertifikat', readonly=False, track_visibility='onchange')
    #kode_lap_usaha = fields.Char(string='Kode Lapangan Usaha', readonly=True, required=True, compute='_get_kode_lap_usaha', track_visibility='onchange')
    kode_lap_usaha = fields.Char(string='Kode Lapangan Usaha', readonly=False, required=True, track_visibility='onchange')
    #kode_bid_pekerjaan = fields.Char(string='Kode Bidang Pekerjaan', readonly=True, required=True, compute='_get_kode_bid_pekerjaan', track_visibility='onchange')
    kode_bid_pekerjaan = fields.Char(string='Kode Bidang Pekerjaan', readonly=False, required=True, track_visibility='onchange')
    #kode_kkni = fields.Char(string='Kualifikasi KKNI', readonly=True, compute='_get_kkni', size= 1, track_visibility='onchange')
    kode_kkni = fields.Char(string='Kualifikasi KKNI', readonly=False, size=1, track_visibility='onchange')
    no_skkni = fields.Char(string='Nomor SKKNI', required=True, size=7, default="KEU.030")
    no_urut = fields.Char(string='Nomor Urut', required=False, readonly=False, size=7)
    no_reg_sertifikat = fields.Char(string='Nomor Registrasi Sertifikat', required=False, readonly=False, compute='_get_no_reg_sertifikasi', track_visibility='onchange')
    no_blanko = fields.Char(string='Nomor Blanko BNSP', required=False, readonly=False, size=14, track_visibility='onchange')
    #waktu_ujian = fields.Datetime(string='Waktu Ujian', readonly=True, required=True, compute='_get_waktu_ujian', track_visibility='onchange')
    waktu_ujian = fields.Datetime(string='Waktu', readonly=False, required=True, track_visibility='onchange', help="Waktu Uji Kompetensi/Refreshment")
    #tahun_ujian = fields.Char(string='Tahun', readonly=True, compute='_get_tahun_uji', size=4, track_visibility='onchange', help="Tahun Uji Kompetensi/Refreshment")
    tahun_ujian = fields.Char(string='Tahun Ujian', readonly=False, size=4, track_visibility='onchange')
    kadaluarsa = fields.Date(string='Berlaku Sampai', readonly=False, track_visibility='onchange')
    tanggal_sk = fields.Date(string='Tanggal SK', help="Tanda tangan SK Uji Kompetensi/Refreshment", readonly=False)

    active = fields.Boolean(string='Aktif', default=False, track_visibility='onchange')
    jenis_sertifikat = fields.Selection([
        ('kompetensi', 'Uji Kompetensi'),
        ('refreshment', 'Refreshment'),
        ('perpanjangan', 'Perpanjangan'),
        ('metodologi', 'Metodologi'),
        ('gelar_profesi', 'Gelar Profesi')
    ], string="Jenis Sertifikat", required=True, default='kompetensi')
    state = fields.Selection([
        ('draft', 'Draf'),
        ('released', 'Diterbitkan'),
        ('expired', 'Kadaluarsa'),
        ('cancelled', 'Dibatalkan')
    ], string="Status", readonly=False, copy=False, default='draft')

    peserta_uji = fields.Many2one('sis.kontak.partner', string="Peserta Uji", ondelete='restrict', track_visibility='onchange')
    institusi = fields.Many2one('sis.kontak.institusi', string="Institusi", readonly=True, store=True, compute="_get_detail_peserta")
    hasil_uji = fields.Many2one('sis.test.hasil_uji', string="Hasil Uji", ondelete='restrict', track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange')   
    bidang_uji = fields.Many2one('sis.md.bidang_uji', string="Bidang Uji", readonly=True, store=True, compute="_get_bidang_uji")   

    # Untuk keperluan FE, halaman "Data Sertifikat"
    nama_skema_sertifikasi = fields.Char(string="FE - Skema Sertifikasi", readonly=True, store=True, compute="_get_detail_sertifikat")
    nama_peserta_uji = fields.Char(string="FE - Nama Peserta Uji", readonly=True, store=True, compute="_get_detail_sertifikat")
    nia_peserta_uji = fields.Char(string="FE - NIA Peserta Uji", readonly=True, store=True, compute="_get_detail_sertifikat")

    # Related field
    category = fields.Selection(related='peserta_uji.category', string="Kategori", readonly=True, store=True)

    # Additional Field untuk Gelar Profesi
    gelar_profesi = fields.Many2many('sis.test.sertifikat', 'sis_test_sertifikat_rel', 'sertifikat_id', 'gelar_id', string='Sertifikat Gelar Profesi')
    title = fields.Char(string='Title')
    qr_code = fields.Binary("QR Code", attachment=True, store=True)
    hash = fields.Char(string="Hash", store=True)

    def generate_hash(self):
        id = str(self.id)
        self.hash = hashlib.md5(id).hexdigest()[:16]

    def generate_qr_code(self):
        qr = qrcode.QRCode(
            version=1,
            error_correction=qrcode.constants.ERROR_CORRECT_L,
            box_size=10,
            border=4,
        )
        url_temp = self.env['ir.config_parameter'].sudo().get_param('sis_test.default_qr_code_url')
        url = string.replace(url_temp, 'hash_value', self.hash)
        print url
        qr.add_data(url)
        qr.make(fit=True)
        img = qr.make_image()
        temp = BytesIO()
        img.save(temp, format="PNG")
        qr_image = base64.b64encode(temp.getvalue())
        self.qr_code = qr_image

    def generate_hash_all(self):
        if not self:
            all_rec = self.search([])
        else:
            all_rec = self
        for each in all_rec:
            each.generate_hash()

    def generate_qr_code_all(self):
        if not self:
            all_rec = self.search([])
        else:
            all_rec = self
        for each in all_rec:
            each.generate_qr_code()

    # Untuk keperluan CRON, mengubah status sertifikat menjadi Kadaluarsa apabila telah lewat tanggal
    def _set_expired_certificate(self):
        current = datetime.datetime.now()
        sertifikats = self.env['sis.test.sertifikat'].search(
            [('state', '=', 'released'), ('active', '=', True), ('kadaluarsa', '<', current.date())])
        #_logger.debug("This is a test")
        for r in sertifikats:
            r.state = 'expired'
            #_logger.debug("This is expired certificate, no: "+ r.code +"!")      

    @api.depends('peserta_uji')
    def _get_detail_peserta(self):
        for r in self:
            r.institusi = r.peserta_uji.institusi
  

    @api.depends('skema_sertifikasi')
    def _get_bidang_uji(self):
        for r in self:
            r.bidang_uji = r.skema_sertifikasi.bidang_uji         

    # # # Untuk pengaktivasian sertifikat dengan level tertinggi yang aktif
    # @api.depends('peserta_uji', 'bidang_uji')
    # def _get_active_certificate(self):
    # #     _logger.debug("This is a test get active certificate")
    #     for r in self:
    #         # if r.active:
    #         #     r.active = False;
    #         sertifikats = self.env['sis.test.sertifikat'].search([('peserta_uji', '=', r.peserta_uji.id), ('bidang_uji', '=', r.bidang_uji.id)])
    #         if sertifikats:
    #             x = y = 0
    #             for index in range (0, len(sertifikats)):
    #                 if (sertifikats[index].skema_sertifikasi.priority) > x:
    #                     x = sertifikats[index].skema_sertifikasi.priority
    #                     y = index
    #                     _logger.debug("This a certificate for: "+ sertifikats[index].peserta_uji.name +"!")
    #                     _logger.debug("This the priority: "+ str(y) +"!")
    #             sertifikats[y].active = True  

    @api.depends('peserta_uji', 'skema_sertifikasi')
    def _get_detail_sertifikat(self):
        for r in self:
            r.nama_skema_sertifikasi = r.skema_sertifikasi.name
            r.nama_peserta_uji = r.peserta_uji.name
            r.nia_peserta_uji = r.peserta_uji.nia

    @api.depends('waktu_ujian')
    def _get_tahun_uji(self):
        tahun_ujian = False
        for r in self:
            if r.waktu_ujian:
                tahun_ujian = datetime.datetime.strptime(r.waktu_ujian, DEFAULT_SERVER_DATETIME_FORMAT).strftime("%Y")
                r.tahun_ujian = tahun_ujian

    @api.depends('skema_sertifikasi')
    def _get_kkni(self):
        for r in self:
            if r.skema_sertifikasi:
                r.kode_kkni = r.skema_sertifikasi.kualifikasi_kkni.code

    @api.depends('skema_sertifikasi')
    def _get_kode_bid_pekerjaan(self):
        for r in self:
            if r.skema_sertifikasi:
                r.kode_bid_pekerjaan = r.skema_sertifikasi.code_field

    @api.depends('peserta_uji')
    def _get_kode_lap_usaha(self):
        for r in self:
            if r.peserta_uji:
                r.kode_lap_usaha = r.peserta_uji.institusi.code_kbli
    
    @api.depends('hasil_uji')
    def _get_waktu_ujian(self):
        for r in self:
            if r.hasil_uji:
                r.waktu_ujian = r.hasil_uji.start_time

    @api.depends('kode_lap_usaha', 'kode_bid_pekerjaan', 'kode_kkni', 'jenis_sertifikat', 'tahun_ujian')
    def _get_certificate_code(self):
        no_urut = 1
        for r in self:        
            if r.tahun_ujian:
                sequences = self.env['sis.test.sertifikat_sequence'].search([('tahun', '=', r.tahun_ujian),('jenis_sertifikat', '=', r.jenis_sertifikat)])
                if sequences:
                    for sequence in sequences:
                        no_urut = sequence.no_urut + 1
                        sequence.write({'no_urut': no_urut})
                else:
                    self.env['sis.test.sertifikat_sequence'].create({'tahun': r.tahun_ujian, 'jenis_sertifikat': r.jenis_sertifikat, 'no_urut': 1})
                
                r.no_urut = str(no_urut).zfill(7)
                r.code = str(r.kode_lap_usaha) + ' ' + str(r.kode_bid_pekerjaan) + ' ' + str(r.kode_kkni) + ' ' + str(r.no_urut) + ' ' + str(r.tahun_ujian)
    
    @api.depends('no_skkni','peserta_uji', 'tahun_ujian')
    def _get_no_reg_sertifikasi(self):
        for r in self:
            if r.peserta_uji:
                r.no_reg_sertifikat = str(r.no_skkni) + ' ' + str(r.peserta_uji.nia) + ' ' + str(r.tahun_ujian)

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

    @api.model
    def create(self, vals):
        inv = super(Sertifikat, self).create(vals)

        current = datetime.datetime.now()
        error = ''
        selected_priority = ''
        selected_sertificate = self.env['sis.md.skema_sertifikasi'].search([('id', '=', inv.skema_sertifikasi.id)])
        for selected in selected_sertificate:
            selected_priority = selected.priority

        # error = 'test: ' + str(inv.jenis_sertifikat)
        if inv.jenis_sertifikat == 'kompetensi':
            sertifikats = self.env['sis.test.sertifikat'].search(
                [
                    ('state', '=', 'released'),
                    ('active', '=', True),
                    ('skema_sertifikasi', '=', inv.skema_sertifikasi.id),
                    ('peserta_uji', '=', inv.peserta_uji.id),
                    ('kadaluarsa', '>', current.date())
                ])
            for sertifikat in sertifikats:
                if sertifikat.skema_sertifikasi.priority <= selected_priority:
                    error = 'Peserta sudah memiliki sertifikat yang aktif untuk skema ' + inv.skema_sertifikasi.name
        elif inv.jenis_sertifikat == 'perpanjangan':
            sertifikats = self.env['sis.test.sertifikat'].search(
                [
                    ('state', '=', 'released'),
                    ('active', '=', True),
                    ('skema_sertifikasi', '=', inv.skema_sertifikasi.id),
                    ('skema_sertifikasi.priority', '=', selected_priority),
                    ('peserta_uji', '=', inv.peserta_uji.id),
                    ('kadaluarsa', '>', current.date())
                ])
            for sertifikat in sertifikats:
                if sertifikat.id is False:
                    error = 'Perpanjangan gagal. Peserta belum memiliki sertifikat yang aktif untuk skema ' + inv.skema_sertifikasi.name
        elif inv.jenis_sertifikat == 'refreshment':
            sertifikats = self.env['sis.test.sertifikat'].search(
                [
                    ('state', '=', 'released'),
                    ('active', '=', True),
                    ('skema_sertifikasi', '=', inv.skema_sertifikasi.id),
                    ('skema_sertifikasi.priority', '=', selected_priority),
                    ('peserta_uji', '=', inv.peserta_uji.id),
                    ('kadaluarsa', '>', current.date())
                ])
            for sertifikat in sertifikats:
                if sertifikat.id is False:
                    error = 'Refreshment gagal. Peserta belum memiliki sertifikat yang aktif untuk skema ' + inv.skema_sertifikasi.name
        for each in inv:
            each.generate_hash()
            each.generate_qr_code()

        if error == '':
            inv['active'] = True
        else:
            raise osv.except_osv(_("Error!"), _(error))

        return inv

    @api.multi
    def button_list_sertifikat(self):
        query_str = ''' SELECT sertifikat_id from sis_test_sertifikat_rel WHERE gelar_id = %s ''' %(self.id)
        self._cr.execute(query_str)
        sertifikat_ids = self._cr.fetchall()
        ids = []
        for each in sertifikat_ids:
            ids.append(each)
        domain = [
            ('id', 'in', ids)]
        return {
            'name': _('Sertifikat'),
            'domain': domain,
            'res_model': 'sis.test.sertifikat',
            'type': 'ir.actions.act_window',
            'view_id': False,
            'view_mode': 'tree,form',
            'view_type': 'form',
            'help': _('''<p class="oe_view_nocontent_create">
                               Sertifikat...
                            </p>'''),
            'limit': 80
        }

class SequenceSertifikat(models.Model):
    _name = 'sis.test.sertifikat_sequence'
    _inherit = 'mail.thread'
    _rec_name = 'no_urut'
    _description = 'Sequence Sertifikat'

    tahun = fields.Char(string='Tahun', default='2018', track_visibility='onchange', required=True)
    jenis_sertifikat = fields.Selection([
        ('kompetensi', 'Uji Kompetensi'),
        ('refreshment', 'Refreshment'),
        ('perpanjangan', 'Perpanjangan'),
        ('metodologi', 'Metodologi'),
        ('gelar_profesi', 'Gelar Profesi')
    ], string="Jenis Sertifikat", required=True, default='kompetensi')
    no_urut = fields.Integer(string='No Urut', default=0, track_visibility='onchange', required=True)


class HasilUjiTemp(models.Model):
    _name = 'sis.test.hasil_uji_temp'
    _inherit = 'mail.thread'
    _rec_name = 'user_id'
    _description = 'Hasil Uji Temp'

    user_id = fields.Char(string='User ID', track_visibility='onchange')
    form = fields.Text(string='Form')
    time_left = fields.Char(string='Time Left', track_visibility='onchange')
    ip = fields.Char(string='IP Address', track_visibility='onchange')
    timezone = fields.Char(string='Timezone', track_visibility='onchange')
    end_time = fields.Char(string='End Time', track_visibility='onchange')
    last_updated = fields.Char(string='Last Updated', track_visibility='onchange')
    user_name = fields.Char(string='User Name', track_visibility='onchange')
    user_start_time = fields.Char(string='User Start Time', track_visibility='onchange')
    server_start_time = fields.Char(string='Server Start Time', track_visibility='onchange')
    schema = fields.Char(string='Schema', track_visibility='onchange')

    # @api.model
    # def create(self, vals):
        # vals['no_urut'] = self.env['ir.sequence'].next_by_code('sis.test.certificate_no_seq')
        # return super(Sertifikat, self).create(vals)
    
    #     print "+++++++++++++++++++++++++++++++++++++++++++++++++"
    #     print "prepare inherit create function"
    #     print "change the name TI with sequence"
    # #     print "Inherit complete"
    # #     print vals['no_urut']
    # #     print self.tahun_ujian
    # #     print self.kadaluarsa
    # #     print self.kode_kkni
    # #     print self.waktu_ujian
    # #     print self.code
    # #     print "+++++++++++++++++++++++++++++++++++++++++++++++++"

class TranskripNilai(models.Model):
    _name = 'sis.test.transkrip_nilai'
    _inherit = 'mail.thread'

    hasil_uji = fields.Many2one('sis.test.hasil_uji', string="Hasil Uji", ondelete='restrict', track_visibility='onchange', index=True)
    nama_skema_uji = fields.Many2one('sis.bs.skema_uji', related="hasil_uji.skema_uji", string="Skema Uji", readonly=True, store=True)
    detail_hasil_uji_kompetensi = fields.One2many('sis.test.transkrip_nilai_unit_kompetensi', 'transkrip_nilai', string="Detail Nilai Uji Kompetensi")
    detail_hasil_jenis_soal = fields.One2many('sis.test.transkrip_nilai_jenis_soal', 'transkrip_nilai', string="Detail Nilai Jenis Soal")
    overall_score = fields.Float(string='Score Hasil Uji', track_visibility='onchange')
    predikat = fields.Char(string='Predikat')


class TranskripNilaiUnitKompetensi(models.Model):
    _name = 'sis.test.transkrip_nilai_unit_kompetensi'

    unit_kompetensi = fields.Many2one('sis.md.unit_kompetensi', string="Unit Kompetensi", track_visibility='onchange')
    code_unit_kompetensi = fields.Char(related="unit_kompetensi.code", string='Kode Unit Kompetensi', readonly=True, store=True)
    score = fields.Float(string='Score', track_visibility='onchange')
    grade = fields.Char(string='Grade', track_visibility='onchange')
    transkrip_nilai = fields.Many2one('sis.test.transkrip_nilai', string="Transkrip Nilai", track_visibility='onchange', index=True)

class TranskripNilaiJenisSoal(models.Model):
    _name = 'sis.test.transkrip_nilai_jenis_soal'

    jenis_soal = fields.Many2one('sis.bs.jenis_soal', string="Jenis Soal", track_visibility='onchange')
    score = fields.Float(string='Score',  track_visibility='onchange')
    grade = fields.Char(string='Nilai')
    transkrip_nilai = fields.Many2one('sis.test.transkrip_nilai', string="Transkrip Nilai", track_visibility='onchange', index=True)


class Matrix(models.Model):
    _name = 'sis.test.transkrip_nilai_matrix'
    _inherit = 'mail.thread'

    name = fields.Char(string="Nama Konfigurasi", required=True)
    state = fields.Selection([
        ('draft', 'Draft'),
        ('confirmed', 'Dikonfirmasi'),
        ('approved', 'Disetujui'),
        ('used', 'Digunakan')
    ], string="Status", default='draft', track_visibility='onchange')
    matrix_grade = fields.One2many('sis.test.transkrip_nilai_matrix_grade', 'matrix_id', string="Konfigurasi Matrix Grade")
    matrix_predikat = fields.One2many('sis.test.transkrip_nilai_matrix_predikat', 'matrix_id', string="Konfigurasi Matrix Predikat")

    def action_draft(self):
        self.state = 'draft'

    def action_confirmed(self):
        self.state = 'confirmed'

    def action_approved(self):
        any_approve = self.search([('state', '=', 'approved')])
        if any_approve:
            raise ValidationError('Hanya satu matrix nilai yang dapat digunakan (status Diseteujui)')
        self.state = 'approved'

class MatrixNilai(models.Model):
    _name = 'sis.test.transkrip_nilai_matrix_grade'
    _inherit = 'mail.thread'

    matrix_id = fields.Many2one('sis.test.transkrip_nilai_matrix', string="Matrix", track_visibility='onchange', index=True)
    range_score_high = fields.Float(string='Batas Atas Nilai', track_visibility='onchange')
    range_score_low = fields.Float(string='Batas Bawah Nilai', track_visibility='onchange')
    grade = fields.Char(string='Grade')

class MatrixPredikat(models.Model):
    _name = 'sis.test.transkrip_nilai_matrix_predikat'
    _inherit = 'mail.thread'

    matrix_id = fields.Many2one('sis.test.transkrip_nilai_matrix', string="Matrix", track_visibility='onchange', index=True)
    range_score_high = fields.Float(string='Batas Atas Nilai', track_visibility='onchange')
    range_score_low = fields.Float(string='Batas Bawah Nilai', track_visibility='onchange')
    predikat = fields.Char(string='Predikat')

class AssessmentFeedbackQuestion(models.Model):
    _name = 'sis.test.feedback'
    _inherit = 'mail.thread'
    _rec_name = 'question'
    _description = 'Hasil Uji Feedback'

    question = fields.Text(string='Pertanyaan', track_visibility='onchange')
    answer = fields.Boolean(string='Valid', track_visibility='onchange')
    note = fields.Text(string='Catatan', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    hasil_uji = fields.Many2one('sis.test.hasil_uji', string="Hasil Uji", ondelete='restrict', track_visibility='onchange')

