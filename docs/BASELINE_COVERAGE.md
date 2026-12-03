# Baseline Cakupan Route dan Pengujian

Tanggal audit: 3 Desember 2026

## 1. Hasil Eksekusi

| Perintah | Hasil |
|---|---|
| `php artisan test` | **192 test lulus**, **534 assertion**, **0 gagal**, **0 dilewati/skipped**; durasi **8,00 detik** |
| `php artisan route:list --json` | **142 route efektif**, termasuk entry `HEAD` pada route `GET|HEAD` |

Kriteria pencatatan:

- Test dihitung sebagai “menyentuh route” hanya bila method test benar-benar mengirim HTTP request ke route tersebut, baik melalui named route maupun URL konkret/dinamis.
- Pembuatan URL untuk `assertRedirect`, `assertSee`, atau form action saja **tidak** dihitung sebagai pemanggilan route.
- Test model/service yang tidak mengirim request dan render view langsung (`$this->view(...)`) tidak dihitung sebagai pemanggilan route.
- Untuk kontrol `GET|HEAD`, test yang tercatat adalah request `GET`; `HEAD` merupakan method route tambahan, bukan test terpisah.
- Hasil akhir: **66 route disentuh** dan **76 route tidak disentuh** oleh test di `tests/`.

## 2. Route yang Tersentuh Test

Kolom “Cek database/storage?” menunjukkan bahwa method test bersangkutan mengandung pemeriksaan persistence yang relevan, bukan sekadar menyusun data test. Tanda **DB** berarti pemeriksaan database/model; **Storage** berarti pemeriksaan file storage.

| Route | Method controller | Test yang menyentuh (file dan method) | Jalur yang diuji | Cek database/storage? |
|---|---|---|---|---|
| `GET /` | `Closure` | `Feature/ExampleTest.php::test_the_application_returns_a_successful_response` | normal | tidak |
| `GET /bimtek/{bimtek}` (`bimtek.show`) | `BimtekController@show` | `Feature/BimtekGovernanceWorkflowTest.php::participant_view_hides_material_tab_when_disabled`; `rejected_bimtek_does_not_show_cancellation_action`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_rejects_management_actions`; `cancelled_bimtek_blocks_task_and_attendance_features`; `Feature/SuratUndanganWorkflowTest.php::upload_rejects_unsupported_file_with_visible_message`; `upload_rejects_file_larger_than_five_megabytes_with_visible_message` | normal, validasi, status tidak valid, file | tidak |
| `PUT /bimtek/{bimtek}` (`bimtek.update`) | `BimtekController@update` | `Feature/SertifikatTaskEligibilityTest.php::regular_bimtek_update_preserves_existing_task_criteria` | normal | ya — DB |
| `GET /bimtek/{bimtek}/absensi` (`bimtek.absensi.index`) | `AbsensiController@index` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::verified_peserta_can_access_absensi`; `invited_peserta_redirected_to_upload_form_from_absensi`; `pic_bypasses_middleware`; `middleware_skips_if_no_verification_required`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management`; `cancelled_bimtek_blocks_task_and_attendance_features` | normal, otorisasi, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/absensi` (`bimtek.absensi.store`) | `AbsensiController@store` | `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management` | status tidak valid | ya — DB |
| `GET /bimtek/{bimtek}/absensi/create` (`bimtek.absensi.create`) | `AbsensiController@create` | `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management` | status tidak valid | ya — DB |
| `GET /bimtek/{bimtek}/absensi/{sesi}` (`bimtek.absensi.show`) | `AbsensiController@show` | `Feature/AbsensiManualAttendanceDisplayTest.php::attendance_session_shows_form_for_unattended_participants`; `Feature/BimtekGovernanceWorkflowTest.php::panitia_can_view_online_attendance_proof` | normal, file | ya — Storage |
| `GET /bimtek/{bimtek}/absensi/{sesi}/kehadiran/{user}/bukti` (`bimtek.absensi.view-proof`) | `AbsensiController@lihatBukti` | `Feature/BimtekGovernanceWorkflowTest.php::panitia_can_view_online_attendance_proof`; `participant_cannot_open_other_attendance_proofs`; `participant_can_view_own_attendance_proof` | normal, otorisasi, file | ya — Storage |
| `POST /bimtek/{bimtek}/absensi/{sesi}/scan` (`bimtek.absensi.scan-qr`) | `AbsensiController@scanQr` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::unverified_peserta_blocked_from_absensi_hadir` | otorisasi | tidak |
| `POST /bimtek/{bimtek}/add-pemateri` (`bimtek.add-pemateri`) | `BimtekController@storePemateri` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_add_pemateri_during_registration`; `pemateri_cannot_be_added_after_preparation_is_complete` | normal, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/ajukan-revisi` (`bimtek.request-revisi`) | `BimtekController@requestRevisi` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_request_revision_from_final_approval`; `non_pic_cannot_request_revision` | normal, otorisasi, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/dokumen/{userId}/{syaratId}/approve` (`bimtek.verifikasi-dokumen.approve`) | `VerifikasiDokumenController@approve` | `Feature/VerifikasiDokumenControllerTest.php::pic_can_approve_document`; `panitia_can_approve_document`; `approve_all_documents_sets_peserta_verified` | normal, otorisasi | ya — DB |
| `GET /bimtek/{bimtek}/dokumen/{userId}/{syaratId}/download` (`bimtek.verifikasi-dokumen.download`) | `VerifikasiDokumenController@download` | `Feature/VerifikasiDokumenControllerTest.php::pic_can_preview_pdf_inline_and_download_it_separately`; `peserta_can_download_own_document`; `peserta_cannot_download_others_document`; `pic_can_download_any_document` | normal, otorisasi, file | ya — Storage |
| `GET /bimtek/{bimtek}/dokumen/{userId}/{syaratId}/preview` (`bimtek.verifikasi-dokumen.preview`) | `VerifikasiDokumenController@preview` | `Feature/VerifikasiDokumenControllerTest.php::pic_can_preview_pdf_inline_and_download_it_separately`; `uploaded_image_can_be_previewed_inline` | normal, file | ya — Storage |
| `POST /bimtek/{bimtek}/dokumen/{userId}/{syaratId}/reject` (`bimtek.verifikasi-dokumen.reject`) | `VerifikasiDokumenController@reject` | `Feature/VerifikasiDokumenControllerTest.php::pic_can_reject_document_with_catatan`; `reject_requires_catatan` | normal, validasi | ya — DB |
| `GET /bimtek/{bimtek}/download-draft` (`bimtek.download-draft`) | `BimtekController@downloadDraft` | `Feature/SuratUndanganWorkflowTest.php::invitation_can_be_previewed_and_downloaded` | normal, file | tidak |
| `POST /bimtek/{bimtek}/generate-invite-code` (`bimtek.generate-invite`) | `BimtekController@generateInviteCode` | `Feature/BimtekGovernanceWorkflowTest.php::internal_bimtek_cannot_generate_public_registration_link`; `Feature/LockedBimtekManagementTest.php::cancelled_external_bimtek_cannot_generate_invitation_link` | status tidak valid | tidak |
| `PATCH /bimtek/{bimtek}/kriteria-tugas` (`bimtek.kriteria-tugas`) | `BimtekController@updateKriteriaTugas` | `Feature/SertifikatTaskEligibilityTest.php::pic_can_configure_task_certificate_criteria_during_preparation` | normal | ya — DB |
| `POST /bimtek/{bimtek}/materi` (`bimtek.materi.store`) | `MateriController@store` | `Feature/MateriValidationAndLaporanTest.php::oversized_material_reports_size_error_before_format_error`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_rejects_management_actions` | validasi, status tidak valid, file | tidak |
| `GET /bimtek/{bimtek}/materi` (`bimtek.materi.index`) | `MateriController@index` | `Feature/LockedBimtekManagementTest.php::completed_bimtek_rejects_management_actions` | status tidak valid | tidak |
| `GET /bimtek/{bimtek}/peserta` (`bimtek.peserta.index`) | `PesertaController@index` | `Feature/BimtekGovernanceWorkflowTest.php::internal_bimtek_participant_page_hides_document_verification_actions`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_rejects_management_actions`; `Feature/PesertaImportFeedbackTest.php::participant_page_shows_template_link_and_import_errors` | normal, validasi, status tidak valid | tidak |
| `POST /bimtek/{bimtek}/peserta` (`bimtek.peserta.store`) | `PesertaController@store` | `Feature/BimtekGovernanceWorkflowTest.php::internal_bimtek_rejects_external_participant`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_rejects_management_actions`; `Feature/PesertaControllerVerificationTest.php::assign_existing_peserta_sends_email_if_verification_required`; `assign_existing_peserta_sets_invited_status_if_verification_required`; `assign_existing_peserta_does_not_send_email_if_no_verification`; `success_message_mentions_verification_email_when_sent` | normal, otorisasi, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/peserta/import` (`bimtek.peserta.import`) | `PesertaController@import` | `Feature/PesertaImportFeedbackTest.php::import_reports_actual_csv_line_numbers_for_invalid_rows`; `import_reports_errors_and_already_registered_participants_without_creating_users` | validasi, file | ya — DB |
| `POST /bimtek/{bimtek}/peserta/new` (`bimtek.peserta.store-new`) | `PesertaController@storeNew` | `Feature/PesertaControllerVerificationTest.php::store_new_peserta_sends_two_emails_if_verification_required`; `store_new_peserta_sets_invited_status_correctly`; `store_new_peserta_without_verification_only_sends_credentials_email` | normal | ya — DB |
| `GET /bimtek/{bimtek}/preview-draft` (`bimtek.preview-draft`) | `BimtekController@previewDraft` | `Feature/SuratUndanganWorkflowTest.php::invitation_can_be_previewed_and_downloaded` | normal, file | tidak |
| `PATCH /bimtek/{bimtek}/rundown` (`bimtek.rundown.update`) | `BimtekController@updateRundown` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_update_rundown` | normal | ya — DB |
| `GET /bimtek/{bimtek}/sertifikat` (`bimtek.sertifikat.index`) | `SertifikatController@index` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::verified_peserta_can_access_sertifikat`; `rejected_peserta_redirected_to_upload_form_from_sertifikat`; `Feature/SertifikatGenerationTest.php::delete_certificate_form_is_not_nested_inside_the_generate_form`; `completed_bimtek_rejects_certificate_generation_and_deletion` | normal, otorisasi, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/sertifikat/generate` (`bimtek.sertifikat.generate`) | `SertifikatController@generate` | `Feature/SertifikatGenerationTest.php::pic_can_generate_certificate_while_bimtek_is_running`; `completed_bimtek_rejects_certificate_generation_and_deletion` | normal, status tidak valid, file | ya — DB, Storage |
| `DELETE /bimtek/{bimtek}/sertifikat/{user}` (`bimtek.sertifikat.destroy`) | `SertifikatController@destroy` | `Feature/SertifikatGenerationTest.php::delete_certificate_form_is_not_nested_inside_the_generate_form`; `completed_bimtek_rejects_certificate_generation_and_deletion` | normal, status tidak valid | ya — DB; penghapusan file fisik tidak dicek |
| `PATCH /bimtek/{bimtek}/status` (`bimtek.update-status`) | `BimtekController@updateStatus` | `Feature/BimtekGovernanceWorkflowTest.php::panitia_cannot_skip_preparation_stages`; `panitia_cannot_cancel_bimtek`; `invalid_status_is_rejected` | validasi, otorisasi, status tidak valid | ya — DB |
| `PATCH /bimtek/{bimtek}/toggle-materi` (`bimtek.toggle-materi`) | `BimtekController@toggleMateri` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_disable_material_requirement_during_preparation`; `pic_can_disable_material_requirement_during_registration` | normal | ya — DB |
| `PATCH /bimtek/{bimtek}/toggle-sertifikat` (`bimtek.toggle-sertifikat`) | `BimtekController@toggleSertifikat` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_toggle_certificate_feature`; `certificate_feature_cannot_be_changed_after_registration` | normal, status tidak valid | ya — DB |
| `GET /bimtek/{bimtek}/tugas` (`bimtek.tugas.index`) | `TugasController@index` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::verified_peserta_can_access_tugas`; `pending_peserta_redirected_to_dashboard`; `panitia_bypasses_middleware`; `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management`; `cancelled_bimtek_blocks_task_and_attendance_features` | normal, otorisasi, status tidak valid | ya — DB |
| `POST /bimtek/{bimtek}/tugas` (`bimtek.tugas.store`) | `TugasController@store` | `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management` | status tidak valid | ya — DB |
| `GET /bimtek/{bimtek}/tugas/create` (`bimtek.tugas.create`) | `TugasController@create` | `Feature/LockedBimtekManagementTest.php::completed_bimtek_blocks_task_and_attendance_management` | status tidak valid | ya — DB |
| `GET /bimtek/{bimtek}/tugas/{tugas}` (`bimtek.tugas.show`) | `TugasController@show` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::unverified_peserta_blocked_from_tugas_show` | otorisasi | tidak |
| `POST /bimtek/{bimtek}/tugas/{tugas}/submit` (`bimtek.tugas.submit`) | `TugasController@submit` | `Feature/CheckVerifiedPesertaMiddlewareTest.php::unverified_peserta_blocked_from_tugas_submit` | otorisasi | tidak |
| `GET /bimtek/{bimtek}/upload-dokumen` (`bimtek.verifikasi-dokumen.upload-form`) | `VerifikasiDokumenController@uploadForm` | `Feature/VerifikasiDokumenControllerTest.php::peserta_can_access_upload_form`; `non_peserta_gets_403_on_upload_form`; `upload_form_groups_document_inputs_in_one_form` | normal, otorisasi | tidak |
| `POST /bimtek/{bimtek}/upload-dokumen` (`bimtek.verifikasi-dokumen.upload`) | `VerifikasiDokumenController@upload` | `Feature/VerifikasiDokumenControllerTest.php::peserta_can_upload_valid_document`; `peserta_can_upload_multiple_documents_together_without_file_collisions`; `upload_requires_at_least_one_selected_document`; `peserta_can_upload_one_document_without_selecting_the_other`; `multiple_upload_validates_all_files_before_saving`; `multiple_upload_rejects_requirements_from_another_bimtek`; `upload_validates_file_type`; `upload_validates_file_size`; `peserta_can_reupload_rejected_document` | normal, validasi, status tidak valid, file | ya — DB, Storage |
| `POST /bimtek/{bimtek}/upload-draft` (`bimtek.upload-draft`) | `BimtekController@uploadDraft` | `Feature/SuratUndanganWorkflowTest.php::pic_can_upload_surat_undangan`; `panitia_can_upload_surat_undangan`; `upload_rejects_unsupported_file_with_visible_message`; `upload_rejects_file_larger_than_five_megabytes_with_visible_message`; `pic_and_panitia_can_replace_the_same_invitation_file`; `invitation_can_be_previewed_and_downloaded`; `invitation_uploader_relation_works` | normal, validasi, file | ya — DB, Storage |
| `POST /bimtek/{bimtek}/upload-undangan` (`bimtek.upload-undangan`) | `BimtekController@uploadDraft` | `Feature/SuratUndanganWorkflowTest.php::pic_and_panitia_can_replace_the_same_invitation_file` | normal, file | ya — Storage |
| `GET /bimtek/{bimtek}/verifikasi-dokumen` (`bimtek.verifikasi-dokumen.index`) | `VerifikasiDokumenController@index` | `Feature/BimtekGovernanceWorkflowTest.php::internal_bimtek_blocks_direct_document_verification_access`; `Feature/VerifikasiDokumenControllerTest.php::pic_can_access_verification_dashboard`; `panitia_can_access_verification_dashboard`; `verification_dashboard_opens_only_the_requested_participant_modal`; `peserta_cannot_access_verification_dashboard` | normal, otorisasi, status tidak valid | tidak |
| `PATCH /bimtek/{bimtek}/virtual-meeting` (`bimtek.virtual-meeting.update`) | `BimtekController@updateVirtualMeeting` | `Feature/BimtekGovernanceWorkflowTest.php::pic_can_update_virtual_meeting_url`; `pic_cannot_update_virtual_meeting_url_if_bimtek_is_in_registration` | normal, status tidak valid | ya — DB |
| `GET /confirm-password` (`password.confirm`) | `ConfirmablePasswordController@show` | `Feature/Auth/PasswordConfirmationTest.php::test_confirm_password_screen_can_be_rendered` | normal | tidak |
| `POST /confirm-password` | `ConfirmablePasswordController@store` | `Feature/Auth/PasswordConfirmationTest.php::test_password_can_be_confirmed`; `test_password_is_not_confirmed_with_invalid_password` | normal, validasi | tidak |
| `GET /dashboard` (`dashboard`) | `DashboardController@index` | `Feature/Auth/AuthenticationTest.php::test_authenticated_pages_can_not_be_stored_in_browser_cache`; `Feature/BimtekGovernanceWorkflowTest.php::internal_participant_sees_followed_bimtek_on_dashboard` | normal | tidak |
| `GET /forgot-password` (`password.request`) | `PasswordResetLinkController@create` | `Feature/Auth/PasswordResetTest.php::test_reset_password_link_screen_can_be_rendered` | normal | tidak |
| `POST /forgot-password` (`password.email`) | `PasswordResetLinkController@store` | `Feature/Auth/PasswordResetTest.php::test_reset_password_link_can_be_requested`; `test_reset_password_screen_can_be_rendered`; `test_password_can_be_reset_with_valid_token` | normal | tidak |
| `GET /kepala/pengajuan/{pengajuan}` (`approval.kepala.show`) | `ApprovalController@showKepala` | `Feature/KepalaApprovalDisplayTest.php::kepala_detail_displays_approval_time` | normal | tidak |
| `POST /login` | `AuthenticatedSessionController@store` | `Feature/ActivationControllerTest.php::login_from_invite_link_redirects_user_to_upload_form`; `existing_pending_participant_is_redirected_to_dashboard_after_login`; `invited_participant_with_documents_is_redirected_to_dashboard_after_login`; `Feature/Auth/AuthenticationTest.php::test_users_can_authenticate_using_the_login_screen`; `test_users_can_not_authenticate_with_invalid_password` | normal, validasi, status tidak valid | ya — DB |
| `GET /login` (`login`) | `AuthenticatedSessionController@create` | `Feature/Auth/AuthenticationTest.php::test_login_screen_can_be_rendered`; `Feature/ActivationControllerTest.php::login_from_invite_link_redirects_user_to_upload_form`; `existing_pending_participant_is_redirected_to_dashboard_after_login`; `invited_participant_with_documents_is_redirected_to_dashboard_after_login` | normal | ya — DB |
| `POST /logout` (`logout`) | `AuthenticatedSessionController@destroy` | `Feature/Auth/AuthenticationTest.php::test_users_can_logout` | normal | tidak |
| `PUT /password` (`password.update`) | `PasswordController@update` | `Feature/Auth/PasswordUpdateTest.php::test_password_can_be_updated`; `test_correct_password_must_be_provided_to_update_password` | normal, validasi | ya — DB |
| `GET /pengajuan/create` (`pengajuan.create`) | `PengajuanController@create` | `Feature/PengajuanDraftTest.php::draft_buttons_bypass_native_browser_validation` | normal | tidak |
| `PUT/PATCH /pengajuan/{pengajuan}` (`pengajuan.update`) | `PengajuanController@update` | `Feature/PengajuanDraftTest.php::submitting_an_edited_draft_rejects_a_past_start_date` | validasi | tidak |
| `GET /pengajuan/{pengajuan}` (`pengajuan.show`) | `PengajuanController@show` | `Feature/PengajuanDetailTest.php::detail_displays_kepala_approval_time`; `detail_displays_ppk_approval_time` | normal | tidak |
| `GET /pengajuan/{pengajuan}/edit` (`pengajuan.edit`) | `PengajuanController@edit` | `Feature/PengajuanDraftTest.php::draft_buttons_bypass_native_browser_validation` | normal | tidak |
| `GET /ppk/pengajuan/{pengajuan}` (`approval.ppk.show`) | `ApprovalController@showPpk` | `Feature/PpkBudgetValidationDisplayTest.php::ppk_detail_displays_sbm_validation_for_each_budget_item`; `ppk_detail_displays_approval_time` | normal | tidak |
| `GET /profile` (`profile.edit`) | `ProfileController@edit` | `Feature/ProfileTest.php::test_profile_page_is_displayed` | normal | tidak |
| `PATCH /profile` (`profile.update`) | `ProfileController@update` | `Feature/ProfileTest.php::test_profile_information_can_be_updated`; `test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged` | normal | ya — DB |
| `DELETE /profile` (`profile.destroy`) | `ProfileController@destroy` | `Feature/ProfileTest.php::test_user_can_delete_their_account`; `test_correct_password_must_be_provided_to_delete_account` | normal, validasi | tidak |
| `GET /register` (`register.invite`) | `ActivationController@showRegistrationForm` | `Feature/ActivationControllerTest.php::internal_bimtek_rejects_public_registration_link` | status tidak valid | ya — DB |
| `POST /register` (`register.submit`) | `ActivationController@submitRegistration` | `Feature/ActivationControllerTest.php::internal_bimtek_rejects_public_registration_link`; `existing_account_is_not_overwritten_during_registration` | normal, status tidak valid | ya — DB |
| `POST /register/join` (`register.join`) | `ActivationController@joinExisting` | `Feature/ActivationControllerTest.php::logged_in_user_can_join_bimtek_from_invite_link`; `logged_in_user_can_join_bimtek_without_document_verification`; `joining_existing_bimtek_does_not_duplicate_participant`; `user_cannot_join_bimtek_after_registration_is_closed` | normal, status tidak valid | ya — DB |
| `GET /reset-password/{token}` (`password.reset`) | `NewPasswordController@create` | `Feature/Auth/PasswordResetTest.php::test_reset_password_screen_can_be_rendered` | normal | tidak |
| `POST /reset-password` (`password.store`) | `NewPasswordController@store` | `Feature/Auth/PasswordResetTest.php::test_password_can_be_reset_with_valid_token` | normal | ya — DB/model password |

## 3. Route yang Sama Sekali Tidak Tersentuh Test

Tidak ada request HTTP dari `tests/` yang memanggil 76 route berikut.

| Route | HTTP | Nama route | Method controller |
|---|---|---|---|
| `/admin/log-sistem` | `GET|HEAD` | `admin.log-sistem.index` | `LogSistemController@index` |
| `/admin/log-sistem/clear-all` | `POST` | `admin.log-sistem.clear-all` | `LogSistemController@clearAll` |
| `/admin/log-sistem/export` | `GET|HEAD` | `admin.log-sistem.export` | `LogSistemController@export` |
| `/admin/log-sistem/{logSistem}` | `GET|HEAD` | `admin.log-sistem.show` | `LogSistemController@show` |
| `/admin/log-sistem/{logSistem}` | `DELETE` | `admin.log-sistem.destroy` | `LogSistemController@destroy` |
| `/admin/users` | `GET|HEAD` | `admin.users.index` | `UserController@index` |
| `/admin/users` | `POST` | `admin.users.store` | `UserController@store` |
| `/admin/users/create` | `GET|HEAD` | `admin.users.create` | `UserController@create` |
| `/admin/users/{user}` | `GET|HEAD` | `admin.users.show` | `UserController@show` |
| `/admin/users/{user}` | `PUT|PATCH` | `admin.users.update` | `UserController@update` |
| `/admin/users/{user}` | `DELETE` | `admin.users.destroy` | `UserController@destroy` |
| `/admin/users/{user}/edit` | `GET|HEAD` | `admin.users.edit` | `UserController@edit` |
| `/admin/users/{user}/reset-password` | `PATCH` | `admin.users.reset-password` | `UserController@resetPassword` |
| `/bimtek` | `GET|HEAD` | `bimtek.index` | `BimtekController@index` |
| `/bimtek/{bimtek}/absensi/rekap` | `GET|HEAD` | `bimtek.absensi.rekap` | `AbsensiController@rekap` |
| `/bimtek/{bimtek}/absensi/{sesi}` | `PUT` | `bimtek.absensi.update` | `AbsensiController@update` |
| `/bimtek/{bimtek}/absensi/{sesi}` | `DELETE` | `bimtek.absensi.destroy` | `AbsensiController@destroy` |
| `/bimtek/{bimtek}/absensi/{sesi}/edit` | `GET|HEAD` | `bimtek.absensi.edit` | `AbsensiController@edit` |
| `/bimtek/{bimtek}/absensi/{sesi}/hadir-online` | `POST` | `bimtek.absensi.hadir-online` | `AbsensiController@hadirOnline` |
| `/bimtek/{bimtek}/absensi/{sesi}/kehadiran/{user}` | `DELETE` | `bimtek.absensi.delete-record` | `AbsensiController@hapusKehadiran` |
| `/bimtek/{bimtek}/absensi/{sesi}/qr` | `GET|HEAD` | `bimtek.absensi.qr` | `AbsensiController@showQr` |
| `/bimtek/{bimtek}/absensi/{sesi}/scan` | `GET|HEAD` | `bimtek.absensi.scan-interface` | `AbsensiController@scanInterface` |
| `/bimtek/{bimtek}/absensi/{sesi}/tambah-kehadiran` | `POST` | `bimtek.absensi.tambah-kehadiran` | `AbsensiController@tambahKehadiran` |
| `/bimtek/{bimtek}/absensi/{sesi}/toggle-status` | `PATCH` | `bimtek.absensi.toggle-status` | `AbsensiController@toggleStatus` |
| `/bimtek/{bimtek}/activation-tokens/export` | `GET|HEAD` | `bimtek.activation-tokens.export` | `BimtekController@exportActivationTokens` |
| `/bimtek/{bimtek}/assign-panitia` | `POST` | `bimtek.assign-panitia` | `BimtekController@assignPanitia` |
| `/bimtek/{bimtek}/edit` | `GET|HEAD` | `bimtek.edit` | `BimtekController@edit` |
| `/bimtek/{bimtek}/materi/create` | `GET|HEAD` | `bimtek.materi.create` | `MateriController@create` |
| `/bimtek/{bimtek}/materi/{materi}` | `PUT` | `bimtek.materi.update` | `MateriController@update` |
| `/bimtek/{bimtek}/materi/{materi}` | `DELETE` | `bimtek.materi.destroy` | `MateriController@destroy` |
| `/bimtek/{bimtek}/materi/{materi}/download` | `GET|HEAD` | `bimtek.materi.download` | `MateriController@download` |
| `/bimtek/{bimtek}/materi/{materi}/edit` | `GET|HEAD` | `bimtek.materi.edit` | `MateriController@edit` |
| `/bimtek/{bimtek}/materi/{materi}/preview` | `GET|HEAD` | `bimtek.materi.preview` | `MateriController@preview` |
| `/bimtek/{bimtek}/peserta` | `DELETE` | `bimtek.peserta.bulk-destroy` | `PesertaController@bulkDestroy` |
| `/bimtek/{bimtek}/peserta/export` | `GET|HEAD` | `bimtek.peserta.export` | `PesertaController@export` |
| `/bimtek/{bimtek}/peserta/list` | `GET|HEAD` | `bimtek.show.peserta` | `PesertaController@index` |
| `/bimtek/{bimtek}/peserta/{user}` | `DELETE` | `bimtek.peserta.destroy` | `PesertaController@destroy` |
| `/bimtek/{bimtek}/peserta/{user}/change-role` | `PATCH` | `bimtek.peserta.change-role` | `PesertaController@changeRole` |
| `/bimtek/{bimtek}/remove-pemateri/{pemateri}` | `DELETE` | `bimtek.remove-pemateri` | `BimtekController@destroyPemateri` |
| `/bimtek/{bimtek}/remove-peserta/{user}` | `POST` | `bimtek.remove-peserta` | `BimtekController@removePeserta` |
| `/bimtek/{bimtek}/sertifikat/{user}/download` | `GET|HEAD` | `bimtek.sertifikat.download` | `SertifikatController@download` |
| `/bimtek/{bimtek}/sertifikat/{user}/preview` | `GET|HEAD` | `bimtek.sertifikat.preview` | `SertifikatController@preview` |
| `/bimtek/{bimtek}/toggle-tugas` | `PATCH` | `bimtek.toggle-tugas` | `BimtekController@toggleTugas` |
| `/bimtek/{bimtek}/tugas/{tugas}` | `PUT` | `bimtek.tugas.update` | `TugasController@update` |
| `/bimtek/{bimtek}/tugas/{tugas}` | `DELETE` | `bimtek.tugas.destroy` | `TugasController@destroy` |
| `/bimtek/{bimtek}/tugas/{tugas}/download-instruksi` | `GET|HEAD` | `bimtek.tugas.download-instruksi` | `TugasController@downloadInstruksi` |
| `/bimtek/{bimtek}/tugas/{tugas}/edit` | `GET|HEAD` | `bimtek.tugas.edit` | `TugasController@edit` |
| `/bimtek/{bimtek}/tugas/{tugas}/pengumpulan/{user}/download` | `GET|HEAD` | `bimtek.tugas.download-jawaban` | `TugasController@downloadJawaban` |
| `/bimtek/{bimtek}/tugas/{tugas}/pengumpulan/{user}/grade` | `POST` | `bimtek.tugas.grade` | `TugasController@grade` |
| `/bimtek/{bimtek}/tugas/{tugas}/pengumpulan/{user}/preview` | `GET|HEAD` | `bimtek.tugas.preview-jawaban` | `TugasController@previewJawaban` |
| `/bimtek/{bimtek}/tugas/{tugas}/preview-instruksi` | `GET|HEAD` | `bimtek.tugas.preview-instruksi` | `TugasController@previewInstruksi` |
| `/kepala/pengajuan` | `GET|HEAD` | `approval.kepala.index` | `ApprovalController@indexKepala` |
| `/kepala/pengajuan/{pengajuan}/approve` | `POST` | `approval.kepala.approve` | `ApprovalController@approveKepala` |
| `/kepala/pengajuan/{pengajuan}/reject` | `POST` | `approval.kepala.reject` | `ApprovalController@rejectKepala` |
| `/kepala/pengajuan/{pengajuan}/revisi` | `POST` | `approval.kepala.revisi` | `ApprovalController@revisiKepala` |
| `/laporan` | `GET|HEAD` | `laporan.index` | `LaporanController@index` |
| `/laporan/daftar-bimtek` | `POST` | `laporan.daftar-bimtek` | `LaporanController@daftarBimtek` |
| `/laporan/export-absensi-excel` | `GET|HEAD` | `laporan.export-absensi-excel` | `LaporanController@exportAbsensiExcel` |
| `/laporan/export-peserta-excel` | `GET|HEAD` | `laporan.export-peserta-excel` | `LaporanController@exportPesertaExcel` |
| `/laporan/laporan-kegiatan` | `POST` | `laporan.laporan-kegiatan` | `LaporanController@laporanKegiatan` |
| `/laporan/rekap-absensi` | `POST` | `laporan.rekap-absensi` | `LaporanController@rekapAbsensi` |
| `/laporan/rekap-nilai` | `POST` | `laporan.rekap-nilai` | `LaporanController@rekapNilai` |
| `/laporan/rekap-peserta` | `POST` | `laporan.rekap-peserta` | `LaporanController@rekapPeserta` |
| `/pengajuan` | `GET|HEAD` | `pengajuan.index` | `PengajuanController@index` |
| `/pengajuan` | `POST` | `pengajuan.store` | `PengajuanController@store` |
| `/pengajuan/{pengajuan}` | `DELETE` | `pengajuan.destroy` | `PengajuanController@destroy` |
| `/peserta/download-template` | `GET|HEAD` | `bimtek.peserta.download-template` | `PesertaController@downloadTemplate` |
| `/ppk/pengajuan` | `GET|HEAD` | `approval.ppk.index` | `ApprovalController@indexPpk` |
| `/ppk/pengajuan/{pengajuan}/approve` | `POST` | `approval.ppk.approve` | `ApprovalController@approvePpk` |
| `/ppk/pengajuan/{pengajuan}/reject` | `POST` | `approval.ppk.reject` | `ApprovalController@rejectPpk` |
| `/ppk/pengajuan/{pengajuan}/revisi` | `POST` | `approval.ppk.revisi` | `ApprovalController@revisiPpk` |
| `/rt` | `GET|HEAD` | `rt.index` | `RtController@index` |
| `/rt/{pengajuan}` | `GET|HEAD` | `rt.show` | `RtController@show` |
| `/rt/{pengajuan}` | `PATCH` | `rt.update` | `RtController@update` |
| `/storage/{path}` | `GET|HEAD` | `storage.local` | `Closure` |
| `/up` | `GET|HEAD` | — | `Closure` |

## 4. Perbandingan dengan Inventaris

### Klaim yang Sesuai

| Klaim inventaris | Verifikasi aktual |
|---|---|
| `142 route efektif` | Sesuai. `php artisan route:list --json` menghasilkan 142 entry. |
| `192 test lulus, 534 assertion` | Sesuai. Seluruh 192 lulus tanpa skipped/gagal. |
| Test Admin pengguna tidak ditemukan | Sesuai. Delapan route `admin/users` seluruhnya tidak disentuh. |
| Test controller log sistem tidak ditemukan | Sesuai. Lima route log sistem seluruhnya tidak disentuh. |
| Aksi approve/reject/revisi Kepala belum diuji langsung | Sesuai. Hanya endpoint detail Kepala yang disentuh. |
| Aksi approve/reject/revisi PPK belum diuji langsung | Sesuai. Hanya endpoint detail PPK yang disentuh. |
| Test `RtController` tidak ditemukan | Sesuai. Ketiga route RT tidak disentuh. |
| Export laporan/log tidak diuji langsung | Sesuai. Seluruh route export, termasuk token aktivasi, peserta, log, dan laporan Excel, tidak disentuh. |
| CRUD materi normal belum lengkap | Sesuai. Hanya `store` (validasi/terkunci) dan `index` (terkunci) disentuh; update, destroy, edit, preview, dan download tidak. |
| CRUD tugas, submit normal, preview/download, dan grade belum lengkap | Sesuai. Submit hanya diuji sampai middleware; grade dan endpoint file seluruhnya tidak disentuh. |
| CRUD absensi, QR, presensi online/manual, dan rekap belum lengkap | Sesuai. Request normal hanya menyentuh index/show dan bukti; mayoritas endpoint aksi absensi tidak tersentuh. |
| Kode undangan belum memiliki jalur sukses dan export | Sesuai. `generate-invite-code` hanya dipanggil untuk penolakan internal/dibatalkan; export token tidak tersentuh. |

### Klaim Tidak Sesuai, Tidak Lengkap, atau Terlalu Luas

| Klaim inventaris | Temuan audit | Status |
|---|---|---|
| Durasi “32,73 detik” | Run baseline aktual selesai dalam **8,00 detik**. Nilai test/assertion tetap benar, tetapi durasi tidak sama dengan baseline ini. | Tidak sesuai untuk run aktual |
| Dashboard diuji “sebagian pada `ActivationControllerTest` dan `BimtekGovernanceWorkflowTest`” | `ActivationControllerTest` hanya memastikan redirect menuju dashboard/upload, bukan request ke controller dashboard. Endpoint `GET /dashboard` benar-benar dipanggil oleh `BimtekGovernanceWorkflowTest` dan `Auth/AuthenticationTest`. | Referensi test tidak tepat |
| Surat undangan berstatus **Kuat** | Terdapat jalur normal, validasi file, replacement, preview/download, dan pemulihan uploader. Namun tidak ditemukan test role yang tidak berwenang; definisi “Kuat” pada dokumen mengharuskan jalur otorisasi. | Status terlalu kuat |
| Materi memiliki cakupan “akses” | Tidak ada request normal ke `materi.index`; satu test hanya menunjukkan tab materi dinonaktifkan dari `bimtek.show`, sedangkan `materi.index` baru disentuh untuk Bimtek selesai. Endpoint CRUD/file tetap kosong. | Klaim akses terlalu luas |
| Penghapusan sertifikat normal “masih sebagian” tanpa rincian | Ada pemanggilan langsung jalur hapus normal yang memverifikasi record hilang dari database. Kekurangannya spesifik: preview/download dan penghapusan file storage tidak diuji. | Klaim perlu dipersempit |
| State machine Bimtek berstatus **Kuat** | Banyak test state machine kuat memang ada, tetapi mayoritas memanggil method model `canOpenRegistration`, `canCompletePreparation`, `canStart`, `canComplete`, dan sejenisnya secara langsung. Dari perspektif route, `bimtek.update-status` hanya memiliki tiga test dan tidak membuktikan seluruh transisi. | Benar sebagai unit/model, terlalu luas untuk route |
| Laporan: “Statistik sertifikat terbit” | Test `activity_report_statistics_include_issued_certificate_count` ada, tetapi merender Blade langsung dan tidak memanggil satu pun route/controller `LaporanController`. Jadi klaim menunjukkan test view, bukan cakupan endpoint laporan. | Perlu dibedakan |
| Manajemen peserta: export/template diberi status “minim” | Kedua endpoint (`bimtek.peserta.export` dan `bimtek.peserta.download-template`) tidak pernah dipanggil. Yang diuji hanya keberadaan tautan template pada halaman peserta. Secara endpoint, keduanya tidak tercakup otomatis. | “Minim” menyesatkan jika dibaca sebagai test endpoint |

## 5. Ringkasan Risiko Baseline

- Modul tanpa satu pun route tersentuh: administrasi pengguna, log sistem, approval action Kepala/PPK, Koordinator RT, laporan/ekspor, dan route framework `storage.local`/`up`.
- Cakupan route terbesar berada pada verifikasi dokumen, aktivasi, auth, profil, serta subset governance Bimtek.
- Beberapa test yang menyentuh route hanya menguji branch middleware atau status terkunci. Kehadiran test pada route tersebut bukan bukti jalur normal/controller penuh telah diuji.
- Test model/service tidak boleh dihitung sebagai route coverage. Hal ini paling signifikan pada state machine dan laporan.
