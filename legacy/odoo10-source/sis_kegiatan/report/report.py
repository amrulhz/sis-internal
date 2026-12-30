from odoo import api, models
from odoo.exceptions import UserError
from datetime import datetime, timedelta, date

class ReportPenegasanListPeserta(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_penegasan_list_peserta'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        # result_records = []
        # results = self.env['sis.test.hasil_uji'].search(
        #     [('kegiatan', '=', docs.kegiatan.id), ('state', '=', docs.state)], order="priority asc,score asc")
        # if docs.bidang_uji:
        #     for result in results:
        #         if docs.bidang_uji.id == result.skema_sertifikasi.bidang_uji.id:
        #             result_records.append(result)
        # else:
        #     raise UserError("Mohon pilih Bidang Uji dan Status Hasil Uji")
        # result_records = []
        # kegiatans = self.env['sis.kegiatan.peserta'].search([('kegiatan', '=', 2), ('pic', '=', 1)])
        # for kegiatan in kegiatans:
        #     result_records.append(kegiatan)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'peserta': data['peserta'],
            'kegiatan': data['kegiatan'],
            'skema': data['skema']
        }
        return self.env['report'].render('sis_kegiatan.report_penegasan_list_peserta', docargs)

class ReportFrIa01(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ia_01'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_01(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ia_01', docargs)

class ReportFrIa08(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ia_08'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        form_data = []
        data_hasil_uji = []
        data_dokumen = []
        data_competency = []
        hasil = '-'
        peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            # persyaratan dokumen
            persyaratan = self.env['sis.md.syarat_sertifikasi'].search([
                ('id_schema', '=', p.skema.id), ('tipe_kegiatan', '=', p.kegiatan.tipe_kegiatan)
            ])
            no = 1
            for pm in persyaratan:
                is_valid = False
                is_invalid = False
                is_empty = True
                dokumen_peserta = self.env['sis.kontak.dokumen'].search([
                    ('partner', '=', p.peserta.id), ('name', '=', pm.name)
                ])
                for dp in dokumen_peserta:
                    is_valid = True
                    is_invalid = False
                    is_empty = False

                data_temp = {
                    'no': no,
                    'name': pm.name,
                    'is_valid': is_valid,
                    'is_invalid': is_invalid,
                    'is_empty': is_empty
                }
                no = no + 1
                data_dokumen.append(data_temp)

            # unit competency
            sql = '''SELECT title, code FROM sis_md_unit_kompetensi WHERE id_schema =  %s and active = %s GROUP BY title, code'''
            self._cr.execute(sql, (p.skema.id, True))
            for data in self._cr.dictfetchall():
                temp = {
                    'code': data.get('code') or '',
                    'title': data.get('title') or ''
                }
                data_competency.append(temp)

            # hasil uji
            hasil_uji = self.env['sis.test.hasil_uji'].search([
                ('peserta_uji', '=', peserta_id), ('kegiatan', '=', p.kegiatan.id),
                ('skema_sertifikasi', '=', p.skema.id)
            ])
            for hu in hasil_uji:
                if hu.state == 'competent':
                    hasil = 'Telah memenuhi persyaratan'
                elif hu.state == 'not_competent':
                    hasil = 'Belum memenuhi persyaratan'

            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'level': p.skema.level or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'tuk': p.kegiatan.tuk.name or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'total_document': no,
                'hasil': hasil,
                'data_dokumen': data_dokumen,
                'data_competency': data_competency,
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ia_08', docargs)

class ReportFrIa11(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ia_11'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        form_data = []
        data_hasil_uji = []
        data_competency = []
        peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'

            sql = '''SELECT title, code FROM sis_md_unit_kompetensi WHERE id_schema =  %s and active = %s GROUP BY title, code'''
            self._cr.execute(sql, (p.skema.id, True))
            for data in self._cr.dictfetchall():
                no = 1
                data_questions = []
                code = data.get('code') or ''
                sql2 = '''SELECT * FROM sis_md_unit_kompetensi WHERE id_schema = %s and code = %s and active = %s'''
                self._cr.execute(sql2, (p.skema.id, code, True))
                for data2 in self._cr.dictfetchall():
                    temp2 = {
                        'no': no,
                        'question': data2.get('question') or ''
                    }
                    no = no + 1
                    data_questions.append(temp2)

                temp = {
                    'code': data.get('code') or '',
                    'title': data.get('title') or '',
                    'questions': data_questions
                }
                data_competency.append(temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'level': p.skema.level or '',
                'standard_type': p.skema.standard_type or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'register_date': datetime.strptime(p.create_date, "%Y-%m-%d %H:%M:%S").strftime("%d-%m-%Y") or '',
                'data_competency': data_competency
            }
        print(form_data)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ia_11', docargs)

class ReportFrApl01(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_apl_01'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_01(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_apl_01', docargs)

class ReportFrApl02(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_apl_02'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_02(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_apl_02', docargs)

class ReportFrApl05(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_apl_05'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_05(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_apl_05', docargs)

class ReportFrApl09(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_apl_09'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        form_data = []
        data_hasil_uji = []
        peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_apl_09', docargs)

class ReportFrAk01(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ak_01'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_01(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ak_01', docargs)

class ReportFrAk02(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ak_02'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_02(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ak_02', docargs)

class ReportFrAk03(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ak_03'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_03(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ak_03', docargs)

class ReportFrAk04(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_fr_ak_04'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_04(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_fr_ak_04', docargs)

class ReportSuratPernyataan(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_surat_pernyataan'

    @api.model
    def render_html(self, docids, data=None):
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        form_data = self.env['report.sis_kegiatan.report_custom_function']._get_surat_pernyataan(peserta_id)
        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_data
        }
        return self.env['report'].render('sis_kegiatan.report_surat_pernyataan', docargs)

class ReportPaket01(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_paket_01'

    @api.model
    def render_html(self, docids, data=None):
        form_paket_01 = []
        self.model = self.env.context.get('active_model')
        docs = self.env[self.model].browse(self.env.context.get('active_id'))
        peserta_id = data['form']['peserta_id']
        data_temp = self.env['report.sis_kegiatan.report_custom_function']._get_paket_01(peserta_id)
        form_paket_01.append(data_temp)

        form_data_apl_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_01(peserta_id)
        form_data_apl_02 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_02(peserta_id)
        form_data_ak_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_01(peserta_id)
        form_data_ak_02 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_02(peserta_id)
        form_data_ak_03 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_03(peserta_id)
        form_data_ak_04 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_04(peserta_id)
        form_data_ia_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_01(peserta_id)
        form_data_ia_05 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_05(peserta_id)
        form_surat_pernyataaan = self.env['report.sis_kegiatan.report_custom_function']._get_surat_pernyataan(peserta_id)

        docargs = {
            'doc_ids': self.ids,
            'doc_model': self.model,
            'docs': docs,
            'data': form_paket_01,
            'data_apl_01': form_data_apl_01,
            'data_apl_02': form_data_apl_02,
            'data_ak_04': form_data_ak_04,
            'data_ak_01': form_data_ak_01,
            'data_ia_01': form_data_ia_01,
            'data_ia_05': form_data_ia_05,
            'data_ak_02': form_data_ak_02,
            'data_ak_03': form_data_ak_03,
            'data_surat_pernyataaan': form_surat_pernyataaan
        }
        return self.env['report'].render('sis_kegiatan.report_paket_01', docargs)

class ReportCustomFunction(models.AbstractModel):
    _name = 'report.sis_kegiatan.report_custom_function'

    def _get_fr_apl_01(self, peserta_id):
        form_data = []
        data_preinterview = []
        data_competency = []
        data_dokumen_mandatory = []
        data_dokumen_nonmandatory = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            # kompetensi peserta
            if p.skema:
                for uk in p.skema.unit_kompetensi:
                    data_temp = {
                        'code': uk.code,
                        'title': uk.title
                    }
                    data_competency.append(data_temp)

            # persyaratan dokumen
            persyaratan_mandatory = self.env['sis.md.syarat_sertifikasi'].search([
                ('id_schema', '=', p.skema.id), ('tipe_kegiatan', '=', p.kegiatan.tipe_kegiatan),
                ('classification', '=', 'mandatory')
            ])
            no = 1
            for pm in persyaratan_mandatory:
                is_valid = False
                is_invalid = False
                is_empty = True
                dokumen_peserta = self.env['sis.kontak.dokumen'].search([
                    ('partner', '=', p.peserta.id), ('name', '=', pm.name)
                ])
                for dp in dokumen_peserta:
                    is_valid = True
                    is_invalid = False
                    is_empty = False

                data_temp = {
                    'no': no,
                    'name': pm.name,
                    'is_valid': is_valid,
                    'is_invalid': is_invalid,
                    'is_empty': is_empty
                }
                no = no + 1
                data_dokumen_mandatory.append(data_temp)

            persyaratan_nonmandatory = self.env['sis.md.syarat_sertifikasi'].search([
                ('id_schema', '=', p.skema.id), ('tipe_kegiatan', '=', p.kegiatan.tipe_kegiatan),
                ('classification', '=', 'non_mandatory')
            ])
            no = 1
            for pnm in persyaratan_nonmandatory:
                is_valid = False
                is_invalid = False
                is_empty = True
                dokumen_peserta = self.env['sis.kontak.dokumen'].search([
                    ('partner', '=', p.peserta.id), ('name', '=', pnm.name)
                ])
                for dp in dokumen_peserta:
                    is_valid = True
                    is_invalid = False
                    is_empty = False
                data_temp = {
                    'no': no,
                    'name': pnm.name,
                    'is_valid': is_valid,
                    'is_invalid': is_invalid,
                    'is_empty': is_empty
                }
                no = no + 1
                data_dokumen_nonmandatory.append(data_temp)

            # data pekerjaan
            if p.peserta.pekerjaan:
                institution = p.peserta.pekerjaan[0].institusi.name or ''
                jabatan = p.peserta.pekerjaan[0].jabatan or ''
                office_address = p.peserta.pekerjaan[0].institusi.street or ''
                office_phone = p.peserta.pekerjaan[0].institusi.phone or ''
            else:
                institution = jabatan = office_address = office_phone = ''
            print(p.create_date)
            form_data = {
                'rev': '01',
                'version': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'level': p.skema.level or '',
                'standard_type': p.skema.standard_type or '',
                'asesi': p.peserta.name or '',
                'name': p.peserta.name or '',
                'birth_place': p.peserta.pob or '',
                'birth_date': p.peserta.dob or '',
                'nik': p.peserta.nik or p.peserta.passport or '',
                'gender': p.peserta.gender or '',
                'mother_name': p.peserta.mother_name or '',
                'nationality': p.peserta.nationality or '',
                'address': p.peserta.street or '',
                'mobile': p.peserta.personal_mobile or '',
                'last_education': p.peserta.last_education.name or '',
                'email': p.peserta.email or '',
                'institution': institution or '',
                'jabatan': jabatan or '',
                'office_address': office_address or '',
                'office_phone': office_phone or '',
                'data_competency': data_competency,
                'data_dokumen_mandatory': data_dokumen_mandatory,
                'data_dokumen_nonmandatory': data_dokumen_nonmandatory,
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'register_date': datetime.strptime(p.create_date, "%Y-%m-%d %H:%M:%S").strftime("%d-%m-%Y") or '',
                'data_preinterview': data_preinterview,
                'path_signature_upload': p.peserta.path_signature_upload
            }
        print(form_data)
        return form_data

    def _get_fr_apl_02(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        data_competency = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.no_met or p.sesi.asesor_1.no_met or '-'
            asesor2_nia = p.asesor_2.no_met or p.sesi.asesor_2.no_met or '-'

            sql = '''SELECT title, code FROM sis_md_unit_kompetensi WHERE id_schema =  %s and active = %s GROUP BY title, code'''
            self._cr.execute(sql, (p.skema.id, True))
            for data in self._cr.dictfetchall():
                no = 1
                data_questions = []
                code = data.get('code') or ''
                sql2 = '''SELECT * FROM sis_md_unit_kompetensi WHERE id_schema = %s and code = %s and active = %s'''
                self._cr.execute(sql2, (p.skema.id, code, True))
                for data2 in self._cr.dictfetchall():
                    # element
                    no_element = 1
                    data_elements = []
                    sql3 = '''SELECT * FROM sis_md_element_uk WHERE id_unit_kompetensi =  %s and active = %s'''
                    self._cr.execute(sql3, (data2.get('id'), True))
                    for data3 in self._cr.dictfetchall():
                        temp3 = {
                            'no_element': no_element,
                            'name': data3.get('name') or '',
                            'criteria': data3.get('criteria') or ''
                        }
                        no_element = no_element + 1
                        data_elements.append(temp3)

                    temp2 = {
                        'no': no,
                        'question': data2.get('question') or '',
                        'elements': data_elements
                    }
                    no = no + 1
                    data_questions.append(temp2)

                temp = {
                    'code': data.get('code') or '',
                    'title': data.get('title') or '',
                    'questions': data_questions
                }
                data_competency.append(temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'level': p.skema.level or '',
                'standard_type': p.skema.standard_type or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'register_date': datetime.strptime(p.create_date, "%Y-%m-%d %H:%M:%S").strftime("%d-%m-%Y") or '',
                'data_competency': data_competency
            }
        print(form_data)
        return form_data

    def _get_fr_ak_01(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])

        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)
        return form_data

    def _get_fr_ak_02(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'tuk': p.kegiatan.tuk.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)
        return form_data

    def _get_fr_ak_03(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)
        return form_data

    def _get_fr_ak_04(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji
            }
        print(form_data)
        return form_data

    def _get_fr_ia_01(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        data_competency = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.nia or p.sesi.asesor_1.nia or '-'
            asesor2_nia = p.asesor_2.nia or p.sesi.asesor_2.nia or '-'

            sql = '''SELECT title, code FROM sis_md_unit_kompetensi WHERE id_schema =  %s and active = %s GROUP BY title, code'''
            self._cr.execute(sql, (p.skema.id, True))
            for data in self._cr.dictfetchall():
                no = 1
                data_questions = []
                code = data.get('code') or ''
                sql2 = '''SELECT * FROM sis_md_unit_kompetensi WHERE id_schema = %s and code = %s and active = %s'''
                self._cr.execute(sql2, (p.skema.id, code, True))
                for data2 in self._cr.dictfetchall():
                    temp2 = {
                        'no': no,
                        'question': data2.get('question') or ''
                    }
                    no = no + 1
                    data_questions.append(temp2)

                temp = {
                    'code': data.get('code') or '',
                    'title': data.get('title') or '',
                    'questions': data_questions
                }
                data_competency.append(temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'level': p.skema.level or '',
                'standard_type': p.skema.standard_type or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'tuk': p.kegiatan.tuk.name or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'register_date': datetime.strptime(p.create_date, "%Y-%m-%d %H:%M:%S").strftime("%d-%m-%Y") or '',
                'data_competency': data_competency
            }
        print(form_data)
        return form_data

    def _get_fr_ia_05(self, peserta_id):
        form_data = []
        data_hasil_uji = []
        data_rekomendasi = []
        #peserta_id = data['form']['peserta_id']

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            asesor1 = p.asesor_1.name or p.sesi.asesor_1.name or '-'
            asesor2 = p.asesor_2.name or p.sesi.asesor_2.name or '-'
            asesor1_nia = p.asesor_1.no_met or p.sesi.asesor_1.no_met or '-'
            asesor2_nia = p.asesor_2.no_met or p.sesi.asesor_2.no_met or '-'
            if p.skema_sertifikasi.metode_uji.code == 'EAS':
                assessment = self.env['sis.assessment'].search([
                    ('peserta', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for a in assessment:
                    for r in a.results:
                        soal = ''
                        if r.asesor.id == p.asesor_1.id:
                            if r.soal.question:
                                soal = r.soal.question[0:50] + '...'
                            data_temp = {
                                'no': no,
                                'soal': soal,
                                'is_correct': r.is_competent
                            }
                            no = no + 1
                            data_hasil_uji.append(data_temp)

                    for aq in a.additional_questions:
                        soal = ''
                        if aq.soal:
                            soal = aq.soal[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': aq.soal,
                            'is_correct': aq.is_competent
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)
            else:
                # hardcode jika etest dan asesornya pak markus, maka kosongkan
                if asesor1_nia == 'MET.000.000254.2008':
                    asesor1 = ''
                    asesor1_nia = ''

                hasil_uji = self.sudo().env['sis.test.hasil_uji'].search([
                    ('peserta_uji', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                    ('skema_sertifikasi', '=', p.skema.id)
                ])
                no = 1
                for hu in hasil_uji:
                    print(hu)
                    rekomendasi_temp = {
                        'k': hu.total_correct,
                        'bk': hu.total_wrong,
                        'score': hu.standard_score,
                        'state': hu.state
                    }
                    data_rekomendasi.append(rekomendasi_temp)
                    for j in hu.hasil_uji_jawaban:
                        soal = ''
                        if j.soal.question:
                            soal = j.soal.question[0:50] + '...'
                        data_temp = {
                            'no': no,
                            'soal': soal,
                            'is_correct': j.correct
                        }
                        no = no + 1
                        data_hasil_uji.append(data_temp)

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'asesor1': asesor1 or '',
                'asesor2': asesor2 or '',
                'asesor1_nia': asesor1_nia or '',
                'asesor2_nia': asesor2_nia or '',
                'asesi': p.peserta.name or '',
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y") or '',
                'data_hasil_uji': data_hasil_uji,
                'data_rekomendasi': data_rekomendasi
            }
        print(form_data)
        return form_data

    def _get_surat_pernyataan(self, peserta_id):
        form_data = []
        end_time = ''
        hasil_uji_status = 'not_competent'

        peserta = self.env['sis.kegiatan.peserta'].search([('id', '=', peserta_id)])
        for p in peserta:
            activity_date = datetime.strptime(p.tanggal_uji, "%Y-%m-%d").strftime("%d-%m-%Y")
            hasil_uji = self.sudo().env['sis.test.hasil_uji'].search([
                ('peserta_uji', '=', p.peserta.id), ('kegiatan', '=', p.kegiatan.id),
                ('skema_sertifikasi', '=', p.skema.id)
            ])
            for hu in hasil_uji:
                hasil_uji_status = hu.state
                if hu.end_time:
                    end_time = (datetime.strptime(hu.end_time, "%Y-%m-%d %H:%M:%S") + timedelta(hours=7)).strftime("%d-%m-%Y %H:%M:%S")

            if hasil_uji_status != 'competent':
                nik = ''
                asesi = ''
                end_time = ''
            else:
                nik = p.peserta.nik or p.peserta.passport or ''
                asesi = p.peserta.name or ''

            form_data = {
                'rev': '01',
                'version': '01',
                'title': '01',
                'schema': p.skema.bidang_uji.name or '',
                'qualification': p.skema.kualifikasi_kkni.name or '',
                'schema_no': p.skema.no_schema or '',
                'nik': nik,
                'asesi': asesi,
                'email': p.peserta.email or '',
                'today': (datetime.now() + timedelta(hours=7)).strftime("%d-%m-%Y jam %H:%M"),
                'activity_date': activity_date or '',
                'end_time': end_time or '',
                'hasil_uji_status': hasil_uji_status or ''
            }
        print(form_data)
        return form_data

    def _get_paket_01(self, peserta_id):
        form_data_apl_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_01(peserta_id)
        form_data_apl_02 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_apl_02(peserta_id)
        form_data_ak_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_01(peserta_id)
        form_data_ak_02 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_02(peserta_id)
        form_data_ak_03 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_03(peserta_id)
        form_data_ak_04 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ak_04(peserta_id)
        form_data_ia_01 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_01(peserta_id)
        form_data_ia_05 = self.env['report.sis_kegiatan.report_custom_function']._get_fr_ia_05(peserta_id)
        form_surat_pernyataaan = self.env['report.sis_kegiatan.report_custom_function']._get_surat_pernyataan(peserta_id)

        form_data = {
            'data_apl_01': form_data_apl_01,
            'data_apl_02': form_data_apl_02,
            'data_ak_04': form_data_ak_04,
            'data_ak_01': form_data_ak_01,
            'data_ia_01': form_data_ia_01,
            'data_ia_05': form_data_ia_05,
            'data_ak_02': form_data_ak_02,
            'data_ak_03': form_data_ak_03,
            'data_surat_pernyataaan': form_surat_pernyataaan
        }
        print(form_data)
        return form_data

    def _get_competency(self, skema_id):
        data_competency = []
        sql = '''SELECT title, code FROM sis_md_unit_kompetensi WHERE id_schema =  %s and active = %s GROUP BY title, code'''
        self._cr.execute(sql, (skema_id, True))
        for data in self._cr.dictfetchall():
            no = 1
            data_questions = []
            code = data.get('code') or ''
            sql2 = '''SELECT * FROM sis_md_unit_kompetensi WHERE id_schema = %s and code = %s and active = %s'''
            self._cr.execute(sql2, (skema_id, code, True))
            for data2 in self._cr.dictfetchall():
                temp2 = {
                    'no': no,
                    'question': data2.get('question') or ''
                }
                no = no + 1
                data_questions.append(temp2)

            temp = {
                'code': data.get('code') or '',
                'title': data.get('title') or '',
                'questions': data_questions
            }
            data_competency.append(temp)

        return data_competency
