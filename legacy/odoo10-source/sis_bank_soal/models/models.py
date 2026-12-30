# -*- coding: utf-8 -*-
from ast import literal_eval
from odoo import models, fields, api
from odoo.exceptions import ValidationError
from datetime import date, datetime

class Pertanyaan(models.Model):
    _name = 'sis.bs.pertanyaan'
    _inherit = 'mail.thread'
    _rec_name = 'code'
    _description = 'Pertanyaan'

    code = fields.Char(string='Kode Pertanyaan', required=True, size=10, track_visibility='onchange')
    image = fields.Binary(string="Gambar", attachment=True)
    question = fields.Text(string='Pertanyaan', required=True, track_visibility='onchange')
    type = fields.Selection((('pilihan_ganda','Pilihan Ganda'), ('isian','Isian')), default="pilihan_ganda", string="Tipe Pertanyaan")
    total_options = fields.Integer(string="Opsi Jawaban",compute="calc_total_options")
    correct = fields.Integer(string="Jawaban Benar",compute="calc_correct")
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    opsi_jawaban = fields.One2many('sis.bs.opsi_jawaban', 'pertanyaan', string="Opsi Jawaban", track_visibility='onchange')
    jawaban = fields.One2many('sis.bs.jawaban', 'pertanyaan', string="Jawaban", track_visibility='onchange')

    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", ondelete='restrict', track_visibility='onchange', index=True)
    jenis_soal = fields.Many2one('sis.bs.jenis_soal', string="Jenis Soal", track_visibility='onchange', index=True)
    unit_kompetensi = fields.Many2one('sis.md.unit_kompetensi', string="Unit Kompetensi", track_visibility='onchange')

    @api.one
    @api.depends('opsi_jawaban')
    def calc_total_options(self):
        self.total_options = self.opsi_jawaban.search_count([('pertanyaan','=',self.id)])
    
    @api.one
    @api.depends('opsi_jawaban')
    def calc_correct(self):
        self.correct = self.opsi_jawaban.search_count([('pertanyaan','=',self.id), ('is_correct','=',True)])

    _sql_constraints = [
        ('code_question_uniq', 'unique (code, question)', 'Kode dan pertanyaan harus tunggal/unik!'),
        ('question_skema_uji_uniq', 'unique (question, skema_uji)', 'Pertanyaan terhadap satu skema uji harus tunggal/unik!')
    ]

    @api.model
    def create(self, vals):
        inv = super(Pertanyaan, self).create(vals)
        skema_uji_id = inv.skema_uji.id
        skema = self.env['sis.bs.skema_uji'].search([('id', '=', skema_uji_id)])
        for su in skema:
            su.write({'state': 'draft'})

        return inv

    @api.multi
    def write(self, vals):
        inv = super(Pertanyaan, self).write(vals)
        skema_uji_state = self.skema_uji.state
        skema_uji_id = self.skema_uji.id
        if (skema_uji_state != 'draft'):
            skema = self.env['sis.bs.skema_uji'].search([('id', '=', skema_uji_id)])
            for su in skema:
                su.write({'state': 'draft'})

        return inv

class OpsiJawaban(models.Model):
    _name = 'sis.bs.opsi_jawaban'
    _inherit = 'mail.thread'
    _rec_name = 'answer'
    _description = 'Opsi Jawaban'
    
    answer = fields.Text(string='Jawaban', required=True, track_visibility='onchange')
    is_correct = fields.Boolean(string='Jawaban benar?', default=False, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    pertanyaan = fields.Many2one('sis.bs.pertanyaan', string="Pertanyaan", track_visibility='onchange', index=True)

    _sql_constraints = [
        ('answer_question_uniq', 'unique (answer, pertanyaan)', 'Jawaban terhadap satu pertanyaan harus tunggal/unik!')
    ]

    @api.model
    def create(self, vals):
        inv = super(OpsiJawaban, self).create(vals)
        skema_uji_id = inv.pertanyaan.skema_uji.id
        skema = self.env['sis.bs.skema_uji'].search([('id', '=', skema_uji_id)])
        for su in skema:
            su.write({'state': 'draft'})

        return inv

    @api.multi
    def write(self, vals):
        inv = super(OpsiJawaban, self).write(vals)
        skema_uji_state = self.pertanyaan.skema_uji.state
        skema_uji_id = self.pertanyaan.skema_uji.id
        if (skema_uji_state != 'draft'):
            skema = self.env['sis.bs.skema_uji'].search([('id', '=', skema_uji_id)])
            for su in skema:
                su.write({'state': 'draft'})

        return inv

class Jawaban(models.Model):
    _name = 'sis.bs.jawaban'
    _inherit = 'mail.thread'
    _rec_name = 'answer'
    _description = 'Jawaban'
    
    answer = fields.Char(string='Jawaban', required=False, track_visibility='onchange')
    pertanyaan = fields.Many2one('sis.bs.pertanyaan', string="Pertanyaan", ondelete='restrict', track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

class SkemaUji(models.Model):
    _name = 'sis.bs.skema_uji'
    _inherit = 'mail.thread'
    _rec_name = 'code'
    _description = 'Skema Uji'
    
    code = fields.Char(string='Kode Skema Uji', required=True, size=10, track_visibility='onchange')
    duration = fields.Float(string='Waktu Uji (dalam hitungan jam)', required=True)
    standard_score = fields.Float(string='Standar Nilai', help="Standar Nilai Kelulusan Uji Kompetensi", required=True)
    ketentuan = fields.Html(string='Ketentuan Umum', required=True, track_visibility='onchange')
    is_random_questions = fields.Boolean(string='Acak tampilan pertanyaan?', default=True, track_visibility='onchange')
    is_random_answers = fields.Boolean(string='Acak tampilan jawaban?', default=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')
    total_questions = fields.Integer(string="Total Soal",compute="calc_total_questions")
    total_questions_displayed = fields.Integer(string="Jumlah Soal per sesi", help="Jumlah banyaknya soal yang akan ditampilkan per sesi")

    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", ondelete='restrict', track_visibility='onchange', index=True)

    pertanyaan = fields.One2many('sis.bs.pertanyaan', 'skema_uji', string="Pertanyaan", track_visibility='onchange')
    language = fields.Many2one('res.lang', string="Bahasa", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]", default=33)
    state = fields.Selection([
        ('draft', 'Draft'),
        ('confirmed', 'Confirmed'),
        ('approved', 'Approved')
    ], string="Status", readonly=False, copy=False, default='draft', track_visibility='onchange')
    komposisi_aktif = fields.One2many('sis.bs.komposisi_aktif', 'skema_uji', string='Skema Uji', track_visibility='onchange')
    is_had_komposisi = fields.Boolean(string='Punya Komposisi Aktif')
    sector = fields.Selection([(1, 'Syariah'), (2, 'Konvensional')], string="Sektor", default=2, track_visibility='onchange')

    @api.multi
    def action_confirmed(self):
        self.write({'state': 'confirmed'})

    @api.multi
    def action_approved(self):
        self.write({'state': 'approved'})

    @api.multi
    def action_draft(self):
        self.write({'state': 'draft'})

    @api.one
    @api.depends('pertanyaan')
    def calc_total_questions(self):
        self.total_questions = self.pertanyaan.search_count([('skema_uji','=',self.id)])
    
    _sql_constraints = [
        ('code_skema_sertifikasi_uniq', 'unique (code, skema_sertifikasi)', 'Kode skema uji terhadap satu skema sertifikasi harus tunggal/unik!')
    ] 

    #def open_pertanyaan(self):
    #    action = self.env.ref('sis.bs.pertanyaan.sis_bs_pertanyaan_act').read()[0]
    #    action['domain'] = literal_eval(action['domain'])
    #    action['domain'].append(('pertanyaan', 'child_of', self.ids))
    #    return action

    @api.model
    def get_data_skema_uji(self, skema_sertifikasi, active):
        data_skema = []
        data_pertanyaan = []

        if skema_sertifikasi:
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

        return data_skema

class JenisSoal(models.Model):
    _name = 'sis.bs.jenis_soal'
    _inherit = 'mail.thread'
    _rec_name = 'name'
    _description = 'Jenis Soal'

    code = fields.Char(string='Kode Jenis Soal', required=True, size=10, track_visibility='onchange')
    name = fields.Char(string='Jenis Soal', required=True, track_visibility='onchange')
    active = fields.Boolean(string='Aktif', default=True, track_visibility='onchange')

    @api.model
    def unlink(self):
        if self.env['sis.bs.pertanyaan'].search([('jenis_soal', '=', self.id)]):
            raise ValidationError('Beberapa Pertanyaan masih terkait dengan Jenis Soal ini. Untuk menghapus Jenis Soal anda harus menghapus Pertanyaan yg terkait terlebih dahulu')
        if self.env['sis.bs.komposisi_line'].search([('jenis_soal', '=', self.id)]):
            raise ValidationError('Beberapa Komposisi masih terkait dengan Jenis Soal ini. Untuk menghapus Jenis Soal anda harus menghapus Komposisi yg terkait terlebih dahulu')
        if self.env['sis.bs.komposisi_aktif'].search([('jenis_soal', '=', self.id)]):
            raise ValidationError('Beberapa Komposisi Aktif masih terkait dengan Jenis Soal ini. Untuk menghapus Jenis Soal anda harus menghapus Komposisi Aktif yg terkait terlebih dahulu')
        return super(JenisSoal, self).unlink()


class Komposisi(models.Model):
    _name = 'sis.bs.komposisi'
    _inherit = 'mail.thread'
    _rec_name = 'skema_uji'
    _description = 'Komposisi'

    skema_uji = fields.Many2one('sis.bs.skema_uji',string="Skema Uji", required=True, track_visibility='onchange')
    state = fields.Selection([
        ('draft', 'Draft'),
        ('confirmed', 'Confirmed'),
        ('approved', 'Approved')
    ], string="Status", readonly=False, copy=False, default='draft', track_visibility='onchange')
    komposisi_line = fields.One2many('sis.bs.komposisi_line', 'komposisi', string="Detail Komposisi", track_visibility='onchange')
    language = fields.Many2one('res.lang', string="Bahasa", ondelete='restrict', track_visibility='onchange', domain="[('active','=',True)]", default=33, readonly=True)
    tanggal_approve = fields.Datetime('Tanggal Disetujui', readonly=True, track_visibility='onchange')
    tanggal_confirm = fields.Datetime('Tanggal Dikonfirmasi', readonly=True, track_visibility='onchange')

    @api.onchange('skema_uji')
    def language_change(self):
        self.language = self.skema_uji.language.id

    @api.multi
    def action_confirmed(self):
        total_jumlah_soal = 0
        for rec in self.komposisi_line:
            check_jumlah_soal = self.env['sis.bs.pertanyaan'].search([('active', '=', True),
                                                                      ('jenis_soal', '=', rec.jenis_soal.id),
                                                                      ('unit_kompetensi', '=', rec.unit_kompetensi.id),
                                                                      ('skema_uji', '=', rec.komposisi.skema_uji.id)])
            if len(check_jumlah_soal) < rec.jumlah_soal:
                raise ValidationError('Jumlah pertanyaan Tidak Sesuai Dengan Kriteria Komposisi Soal, Mohon Untuk Memeriksa Pertanyaan atau Mengganti Komposisi Soal ')

            total_jumlah_soal += rec.jumlah_soal

        if self.skema_uji.total_questions_displayed != total_jumlah_soal:
            raise ValidationError('Jumlah Komposisi Soal Tidak Sama Dengan Jumlah Soal per Sesi Skema Uji')
        self.tanggal_confirm = datetime.now()
        self.write({'state': 'confirmed'})

    @api.multi
    def action_draft(self):
        self.write({'state': 'draft'})

    @api.multi
    def action_approved(self):
        if self.skema_uji.komposisi_aktif:
            for rec in self.skema_uji.komposisi_aktif:
                rec.unlink()

        total_jumlah_soal = 0
        for rec in self.komposisi_line:
            env_komposisi_aktif = self.env['sis.bs.komposisi_aktif']
            env_komposisi_aktif.create({
                'skema_uji': self.skema_uji.id,
                'jenis_soal': rec.jenis_soal.id,
                'unit_kompetensi': rec.unit_kompetensi.id,
                'jumlah_soal': rec.jumlah_soal
            }
            )
            total_jumlah_soal += rec.jumlah_soal

        if self.skema_uji.total_questions_displayed != total_jumlah_soal:
            raise ValidationError('Jumlah Komposisi Soal Tidak Sama Dengan Jumlah Soal per Sesi Skema Uji')

        self.tanggal_approve = datetime.now()
        self.write({'state': 'approved'})
        self.skema_uji.is_had_komposisi = True

    @api.multi
    def unlink(self):
        if self.komposisi_line:
            for line in self.komposisi_line:
                line.unlink()

        super(Komposisi, self).unlink()


class KomposisiLine(models.Model):
    _name = 'sis.bs.komposisi_line'
    _inherit = 'mail.thread'
    _rec_name = 'komposisi'
    _description = 'Komposisi Line'

    komposisi = fields.Many2one('sis.bs.komposisi',string="Komposisi", track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', related="komposisi.skema_uji.skema_sertifikasi", string="Skema Sertifikasi")
    unit_kompetensi = fields.Many2one('sis.md.unit_kompetensi', string="Unit Kompetensi", track_visibility='onchange',
                                      domain="[('id_schema', '=', skema_sertifikasi),('active','=',True)]")
    jenis_soal = fields.Many2one('sis.bs.jenis_soal', string="Jenis Soal", track_visibility='onchange')
    jumlah_soal = fields.Integer(string="Jumlah Soal", track_visibility='onchange')

class KomposisiAktif(models.Model):
    _name = 'sis.bs.komposisi_aktif'
    _inherit = 'mail.thread'
    _rec_name = 'skema_uji'
    _description = 'Komposisi Aktif'

    skema_uji = fields.Many2one('sis.bs.skema_uji',string="Skema Uji", required=True, track_visibility='onchange')
    unit_kompetensi = fields.Many2one('sis.md.unit_kompetensi', string="Unit Kompetensi", track_visibility='onchange')
    jenis_soal = fields.Many2one('sis.bs.jenis_soal', string="Jenis Soal", track_visibility='onchange')
    jumlah_soal = fields.Integer(string="Jumlah Soal")

class Score(models.Model):
    _name = 'sis.bs.score'
    _inherit = 'mail.thread'
    _rec_name = 'skema_uji'
    _description = 'Nilai'

    institusi = fields.Many2one('sis.kontak.institusi', string='Institusi', required=True, track_visibility='onchange')
    skema_uji = fields.Many2one('sis.bs.skema_uji', string="Skema Uji", required=True, track_visibility='onchange')
    skema_sertifikasi = fields.Many2one('sis.md.skema_sertifikasi', string="Skema Sertifikasi", compute="_get_skema_sertifikasi", track_visibility='onchange')
    standard_score = fields.Float(string='Standar Nilai', help="Standar Nilai Kelulusan Uji Kompetensi", required=True, track_visibility='onchange')
    state = fields.Selection([
        ('draft', 'Draft'),
        ('confirmed', 'Confirmed'),
        ('approved', 'Approved')
    ], string="Status", readonly=False, copy=False, default='draft', track_visibility='onchange')
    tanggal_mulai = fields.Date('Tanggal Mulai', required=True, track_visibility='onchange')
    tanggal_berakhir = fields.Date('Tanggal Berakhir', required=True, track_visibility='onchange')
    tanggal_approve = fields.Datetime('Tanggal Disetujui', readonly=True, track_visibility='onchange')
    tanggal_confirm = fields.Datetime('Tanggal Dikonfirmasi', readonly=True, track_visibility='onchange')
    is_show = fields.Boolean(string='Tampilkan Hasil Uji', default=True, track_visibility='onchange')

    @api.one
    @api.depends('skema_uji')
    def _get_skema_sertifikasi(self):
        self.skema_sertifikasi = self.skema_uji.skema_sertifikasi.id

    @api.multi
    def action_confirmed(self):
        self.tanggal_confirm = datetime.now()
        self.write({'state': 'confirmed'})

    @api.multi
    def action_draft(self):
        self.write({'state': 'draft'})

    @api.multi
    def action_approved(self):
        self.tanggal_approve = datetime.now()
        self.write({'state': 'approved'})

    @api.model
    def create(self, vals):
        score = super(Score, self).create(vals)
        institusi = score.institusi.id or 0

        # check date start and end > today
        check_date = self._validate_score_date(institusi, score.skema_uji.id, score.tanggal_mulai, score.tanggal_berakhir, score.id)
        if check_date != 'success':
            raise ValidationError(check_date)

        return score

    @api.multi
    def write(self, vals):
        score = super(Score, self).write(vals)
        institusi = self.institusi.id or 0

        # check date start and end > today
        check_date = self._validate_score_date(institusi, self.skema_uji.id, self.tanggal_mulai, self.tanggal_berakhir, self.id)
        if check_date != 'success':
            raise ValidationError(check_date)

        return score

    def _validate_score_date(self, institusi, skema_uji, tanggal_mulai, tanggal_berakhir, id=0):
        filter = ''
        tanggal_mulai = datetime.strptime(tanggal_mulai, '%Y-%m-%d')
        tanggal_berakhir = datetime.strptime(tanggal_berakhir, '%Y-%m-%d')
        #today = datetime.strptime(date.today().strftime("%Y-%m-%d"), '%Y-%m-%d')

        #if tanggal_mulai < today or tanggal_berakhir < today:
        #    return "Tanggal mulai dan tanggal berakhir harus lebih besar dari hari ini"

        # check start > end
        if tanggal_berakhir < tanggal_mulai:
            return "Tanggal mulai tidak bisa lebih besar dari tanggal berakhir"

        # check range start - end doesn't exist
        if id > 0:
            filter = filter + ' AND id != ' + str(id)
        if institusi > 0:
            filter = filter + ' AND institusi = ' + str(institusi)
        else:
            filter = filter + ' AND institusi is null '
        sql = '''SELECT * FROM sis_bs_score 
            WHERE skema_uji = ''' + str(skema_uji) + filter + '''
            AND ((tanggal_mulai <= \'''' + str(tanggal_mulai) + '''\' AND tanggal_berakhir >= \'''' + str(tanggal_mulai) + '''\')
            OR (tanggal_mulai <= \'''' + str(tanggal_berakhir) + '''\' AND tanggal_berakhir >= \'''' + str(tanggal_berakhir) + '''\')
            OR (tanggal_mulai > \'''' + str(tanggal_mulai) + '''\' AND tanggal_berakhir < \'''' + str(tanggal_berakhir) + '''\'))
        '''
        self._cr.execute(sql)
        for data in self._cr.dictfetchall():
            if data:
                print(data)
                return "Rentang tanggal sudah ada. Harap sesuaikan kembali tanggal mulai dan tanggal berakhir"

        return 'success'
