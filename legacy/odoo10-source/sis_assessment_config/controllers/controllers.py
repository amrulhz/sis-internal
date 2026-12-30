# -*- coding: utf-8 -*-
from odoo import http

# class SisAssessmentConfig(http.Controller):
#     @http.route('/sis_assessment_config/sis_assessment_config/', auth='public')
#     def index(self, **kw):
#         return "Hello, world"

#     @http.route('/sis_assessment_config/sis_assessment_config/objects/', auth='public')
#     def list(self, **kw):
#         return http.request.render('sis_assessment_config.listing', {
#             'root': '/sis_assessment_config/sis_assessment_config',
#             'objects': http.request.env['sis_assessment_config.sis_assessment_config'].search([]),
#         })

#     @http.route('/sis_assessment_config/sis_assessment_config/objects/<model("sis_assessment_config.sis_assessment_config"):obj>/', auth='public')
#     def object(self, obj, **kw):
#         return http.request.render('sis_assessment_config.object', {
#             'object': obj
#         })