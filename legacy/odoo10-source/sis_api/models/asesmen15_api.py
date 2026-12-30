# -*- coding: utf-8 -*-

from odoo import models, fields, api
from datetime import datetime, date, timedelta, time
from odoo.exceptions import UserError
import math
from pprint import pprint
import re

class Asesmen15Api(models.Model):
    _name = 'sis.asesmen15.api'
    _description = 'SIS Asesmen15 API'

    @api.model
    def get_validasi(self, user_type, user_id, id=None):
        # try:
        invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
        if invalid:
            return invalid

        data_asesmen = {}
        prepare_validation_process = {}
        validation_process_contribute = {}
        validation_result_contribute = {}
        today = (datetime.now() + timedelta(hours=7)).strftime("%Y-%m-%d")
        asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
        if asesmen:
            for a in asesmen:
                # data certificate
                data_certificate = self.env['sis.asesmen.api']._get_certificate_data(a.skema_sertifikasi.id, a.tujuan_asesmen2, a.id)

                team = [a.asesor_1.name or '', '']
                data_certificate['team'] = team
                data_certificate['period'] = [a.pre_asesmen or False, a.within_asesmen or False, a.post_asesmen or False]
                if a.prepare_validation_process:
                    groups = set([d['group'] for d in a.prepare_validation_process if d['group']])

                    for g in groups:
                        group_list = [{
                            "id": d.id,
                            "name": d.name,
                            "isChecked": d.is_checked
                        } for d in a.prepare_validation_process if d['group'] == g]
                        prepare_validation_process[g] = group_list

                relevan_person_list = []
                if a.relevan_person:
                    for rp in a.relevan_person:
                        member_list = []
                        if rp.member:
                            member_list = [{
                                "id": d.id,
                                "name": d.name or ''
                            } for d in rp.member]

                        relevan_person_list = [{
                            "id": d.id,
                            "name": d.name or '',
                            "member": member_list,
                            "isChecked": d.is_checked,
                            "discussionResult": d.discussion_result
                        } for d in a.relevan_person]

                prepare_validation_process['relevanPerson'] = relevan_person_list

                comparative_reference_list = []
                if a.comparative_reference:
                    # for rp in a.comparative_reference:
                    comparative_reference_list = [{
                        "id": d.id,
                        "name": d.name or '',
                        "isChecked": d.is_checked or False,
                    } for d in a.comparative_reference]

                prepare_validation_process['comparativeReference'] = comparative_reference_list
                prepare_validation_process['comparativeReferenceOther'] = a.comparative_reference_other or ''

                related_documents_list = []
                if a.related_documents:
                    # for rp in a.related_documents:
                    related_documents_list = [{
                        "id": d.id,
                        "name": d.name or '',
                        "isChecked": d.is_checked or False,
                    } for d in a.related_documents]
                prepare_validation_process['relatedDocuments'] = related_documents_list

                communication_skills = [{
                    "name": "Pro Aktif",
                    "isChecked": a.pro_aktif or False
                },
                    {
                        "name": "Active listening",
                        "isChecked": a.aktif_listening or False
                    }]

                communication_skills_others = [a.communication_skills_other or '', a.communication_skills_other2 or '']
                validation_process_contribute['communicationSkills'] = communication_skills
                validation_process_contribute['communicationSkillsOther'] = communication_skills_others

                validation_aspects_list = []
                if a.validation_aspects:
                    # for rp in a.validation_aspects:
                    validation_aspects_list = [{
                        "id": d.id,
                        "name": d.name,
                        "isProofRulesVChecked": d.is_proof_rules_v_checked,
                        "isProofRulesAChecked": d.is_proof_rules_a_checked,
                        "isProofRulesTChecked": d.is_proof_rules_t_checked,
                        "isProofRulesMChecked": d.is_proof_rules_m_checked,
                        "isAssessmentPrincipleVChecked": d.is_assessment_principle_v_checked,
                        "isAssessmentPrincipleRChecked": d.is_assessment_principle_r_checked,
                        "isAssessmentPrincipleF1Checked": d.is_assessment_principle_f1_checked,
                        "isAssessmentPrincipleF2Checked": d.is_assessment_principle_f2_checked
                    } for d in a.validation_aspects]
                validation_process_contribute['validationAspects'] = validation_aspects_list

                validation_finding_and_recommendations_list = []
                if a.validation_finding_and_recommendations:
                    # for rp in a.validation_aspects:
                    validation_finding_and_recommendations_list = [{
                        "id": d.id,
                        "finding": d.finding or '',
                        "recommendation": d.recomendation or '',
                    } for d in a.validation_finding_and_recommendations]
                validation_result_contribute[
                    'validationFindingsAndRecommendations'] = validation_finding_and_recommendations_list

                assessment_improvements_list = []
                if a.assessment_improvements:
                    assessment_improvements_list = [{
                        "id": d.id,
                        "fixingActivity": d.fixing_activity or '',
                        "fixingDate": d.fixing_date or '',
                        "responsiblePerson": d.responsible_person or '',
                    } for d in a.assessment_improvements]
                validation_result_contribute[
                    'assessmentImprovements'] = assessment_improvements_list

                data_asesmen = {
                    "formUrl": "http://www.orimi.com/pdf-test.pdf",
                    'validationData': data_certificate,
                    'prepareValidationProcess': [prepare_validation_process],
                    'validationProcessContribute': [validation_process_contribute],
                    'validationResultContribute': [validation_result_contribute],
                    'asesiInfo': {
                        'signatureDate': today,
                        'name': a.peserta.name or '',
                        'signature': a.peserta.path_signature_upload or '',
                    },
                    'currentAsesorStep': a.current_asesor_step or 0
                }

        if data_asesmen:
            return self.env['sis.asesmen.api']._general_return(200, 'success', data_asesmen)
        else:
            return self.env['sis.asesmen.api']._general_return(400, 'RPC:Data tidak ditemukan.')
        # except Exception as err:
        #     pprint(err)
        #     return self._general_return(500, str(err))

    @api.model
    def post_validasi(self, user_type, user_id, params=None):
        if user_id and params:
            id = params['assessmentId']
            invalid = self.env['sis.asesmen.api']._validate_user(user_type, user_id, id)
            if invalid:
                return invalid

            asesmen = self.env['sis.asesmen'].search([('id', '=', id)])
            if asesmen:
                for a in asesmen:
                    if user_type == 'asesor':  # only asesor
                        # a.write({'signature_asesor': params['signature']})

                        to_update = {
                            'pre_asesmen': params['validationData']['period'][0],
                            'within_asesmen': params['validationData']['period'][1],
                            'post_asesmen': params['validationData']['period'][2],
                        }

                        prepare_validation_process = []
                        prepare_validation_process += params['prepareValidationProcess'][0]['validationPurpose']
                        prepare_validation_process += params['prepareValidationProcess'][0]['validationContext']
                        prepare_validation_process += params['prepareValidationProcess'][0]['validationApproach']

                        to_update['prepare_validation_process'] = self.build_asesmen_detail_list(
                            prepare_validation_process)

                        relevan_person = params['prepareValidationProcess'][0]['relevanPerson']
                        to_update['relevan_person'] = self.build_asesmen_detail_list(
                            relevan_person)

                        comparative_reference = params['prepareValidationProcess'][0]['comparativeReference']
                        to_update['comparative_reference'] = self.build_asesmen_detail_list(
                            comparative_reference)

                        to_update['comparative_reference_other'] = params['prepareValidationProcess'][0]['comparativeReferenceOther']

                        related_documents = params['prepareValidationProcess'][0]['relatedDocuments']
                        to_update['related_documents'] = self.build_asesmen_detail_list(
                            related_documents)

                        if params['validationProcessContribute'][0]['communicationSkills']:
                            for i in params['validationProcessContribute'][0]['communicationSkills']:
                                if i['name'] == 'PRO AKTIF':
                                    to_update['pro_aktif'] = i.isChecked
                                if i['name'] == 'ACTIVE LISTENING':
                                    to_update['aktif_listening'] = i.isChecked

                        if params['validationProcessContribute'][0]['communicationSkillsOther']:
                                    to_update['communication_skills_other'] = params['validationProcessContribute'][0]['communicationSkillsOther'][0] or ''
                                    to_update['communication_skills_other2'] = params['validationProcessContribute'][0]['communicationSkillsOther'][1] or ''

                        validation_aspects = params['validationProcessContribute'][0]['validationAspects']
                        to_update['validation_aspects'] = self.build_asesmen_detail_list(
                            validation_aspects)

                        validation_finding_and_recommendations = params['validationResultContribute'][0]['validationFindingsAndRecommendations']
                        to_update['validation_finding_and_recommendations'] = self.build_asesmen_detail_list(
                            validation_finding_and_recommendations)

                        assessment_improvements = params['validationResultContribute'][0]['assessmentImprovements']
                        to_update['assessment_improvements'] = self.build_asesmen_detail_list(
                            assessment_improvements)

                        pprint(to_update)

                        a.write(to_update)

                return self.env['sis.asesmen.api']._general_return(200, 'success')

        return self.env['sis.asesmen.api']._general_return(400, 'RPC:Proses perubahan data validasi asesemen, gagal.'  )


    @staticmethod
    def camel_to_snake(name):
        name = re.sub('(.)([A-Z][a-z]+)', r'\1_\2', name)
        return re.sub('([a-z0-9])([A-Z])', r'\1_\2', name).lower()

    @staticmethod
    def build_asesmen_detail_list(params):
        ret = []
        pprint(params)
        for item in params:
            print 'before'
            pprint(item)
            for key,val in item.items():
                new_key = Asesmen15Api.camel_to_snake(key)
                item[new_key] = item.pop(key)
                # temporary remove member from relevan person  ,  not clear
                if new_key == 'member':
                    del item[new_key]
            print 'after'
            pprint(item)

            ret.append((1, item['id'], item))

        pprint (ret)
        return ret
