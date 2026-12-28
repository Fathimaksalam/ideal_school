-- Migration: 2026_12_19_054000_seed_full_staff_roster.sql
-- Replace demo staff profiles with the current teaching and non-teaching lists.

DELETE FROM `staff_members`;

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Senior Assistant', 'Sujala M', 'Senior Assistant', '', '9207449901', '/media/staff/demo_sujala_m.jpg', 10, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Kindergarten', 'Reshmi PV', 'Kindergarten Teacher', '', '9400708951', '/media/staff/demo_reshmi_pv.jpg', 20, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Kindergarten', 'Vidya V', 'Kindergarten Teacher', '', '9605381153', '/media/staff/staff_vidya_v.jpg', 30, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Kindergarten', 'Sheeba Rajeev', 'Kindergarten Teacher', '', '8921203533', '/media/staff/staff_sheeba_rajeev.jpg', 40, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Kindergarten', 'Sheena TV', 'Kindergarten Teacher', '', '9544937304', '/media/staff/staff_sheena_tv.jpg', 50, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Kindergarten', 'Thushamole P', 'Kindergarten Teacher', '', '7012545797', '/media/staff/staff_thushamole_p.jpg', 60, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Ayisha TP', 'LP Teacher', '', '9846299590', '/media/staff/demo_ayisha_tp.jpg', 70, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Bindu A', 'LP Teacher', '', '8590348656', '/media/staff/staff_bindu_a.jpg', 80, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Umaisa CH', 'LP Teacher', '', '9645220330', '/media/staff/staff_umaisa_ch.jpg', 90, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Preethi K', 'LP Teacher', '', '9496247872', '/media/staff/staff_preethi_k.jpg', 100, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Gopika', 'LP Teacher', '', '', '/media/staff/staff_gopika.jpg', 110, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Sunila M', 'LP Teacher', '', '9895040432', '/media/staff/staff_sunila_m.jpg', 120, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Prathiba VP', 'LP Teacher', '', '', '/media/staff/staff_prathiba_vp.jpg', 130, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Bineesha', 'LP Teacher', '', '7306087438', '/media/staff/staff_bineesha.jpg', 140, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Remya Krishnan P', 'LP Teacher', '', '9747800282', '/media/staff/staff_remya_krishnan_p.jpg', 150, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'LP Section', 'Naseeba TP', 'LP Teacher', '', '9207448629', '/media/staff/staff_naseeba_tp.jpg', 160, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Jisharani VP', 'UP Teacher', '', '7994562936', '/media/staff/staff_jisharani_vp.jpg', 170, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Sahla M', 'UP Teacher', '', '9744093080', '/media/staff/staff_sahla_m.jpg', 180, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Josmi Joseph', 'UP Teacher', '', '7034749198', '/media/staff/staff_josmi_joseph.jpg', 190, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Raseena L', 'UP Teacher', '', '8848228467', '/media/staff/staff_raseena_l.jpg', 200, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Remya K', 'UP Teacher', '', '9539741204', '/media/staff/staff_remya_k.jpg', 210, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Reshma', 'UP Teacher', '', '9656952239', '/media/staff/staff_reshma.jpg', 220, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'UP Section', 'Dhanya MV', 'UP Teacher', '', '9995338589', '/media/staff/staff_dhanya_mv.jpg', 230, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Muhsina Mohammed', 'High School Teacher', '', '7356219323', '/media/staff/staff_muhsina_mohammed.jpg', 240, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Sameera TK', 'High School Teacher', '', '9544234671', '/media/staff/staff_sameera_tk.jpg', 250, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Shani Shekhar K', 'High School Teacher', '', '9745122314', '/media/staff/staff_shani_shekhar_k.jpg', 260, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Sheela M', 'High School Teacher', '', '9747246582', '/media/staff/staff_sheela_m.jpg', 270, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Rufaida', 'High School Teacher', '', '', '/media/staff/staff_rufaida.jpg', 280, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Remya N', 'High School Teacher', '', '9526617943', '/media/staff/staff_remya_n.jpg', 290, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Jomiya Johny', 'High School Teacher', '', '9061091588', '/media/staff/staff_jomiya_johny.jpg', 300, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'HS Section', 'Dhanya M', 'High School Teacher', '', '9995577732', '/media/staff/staff_dhanya_m.jpg', 310, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'CE Department', 'Rajesh R', 'CE Teacher', '', '8089648511', '/media/staff/staff_rajesh_r.jpg', 320, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'CE Department', 'Ayishath Sahla M', 'CE Teacher', '', '7025033237', '/media/staff/staff_ayishath_sahla_m.jpg', 330, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Moral Department', 'Abdul Hakkeem', 'Moral Education Teacher', '', '9961182385', '/media/staff/staff_abdul_hakkeem.jpg', 340, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Moral Department', 'Siddeeq Sa-adi', 'Moral Education Teacher', '', '9605998995', '/media/staff/staff_siddeeq_sa_adi.jpg', 350, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Moral Department', 'Ashkar ali', 'Moral Education Teacher', '', '8547923602', '/media/staff/staff_ashkar_ali.jpg', 360, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Moral Department', 'Midhlaj', 'Moral Education Teacher', '', '', '/media/staff/staff_midhlaj.jpg', 370, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Moral Department', 'Ramzana Afreen', 'Moral Education Teacher', '', '', '/media/staff/staff_ramzana_afreen.jpg', 380, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'teaching', 'Physical Education', 'Suhasini', 'Physical Education Teacher', '', '8943278534', '/media/staff/staff_suhasini.jpg', 390, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Office Staff', 'Muhammed Shakkeer AK', 'School Secretary', '', '9947290502', '/media/staff/demo_shakkeer.jpg', 10, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Office Staff', 'Fayiza A', 'Accountant', '', '9744270807', '/media/staff/demo_fayiza.jpg', 20, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Office Staff', 'Fathimath Shamla VKP', 'Receptionist', '', '04672285485', '/media/staff/demo_shamla.jpg', 30, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Shyma', 'Supporting Staff', '', '', '/media/staff/staff_shyma.jpg', 40, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Ajitha', 'Supporting Staff', '', '', '/media/staff/staff_ajitha.jpg', 50, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Reena', 'Supporting Staff', '', '', '/media/staff/staff_reena.jpg', 60, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Suma', 'Supporting Staff', '', '', '/media/staff/staff_suma.jpg', 70, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Sheeja', 'Supporting Staff', '', '', '/media/staff/staff_sheeja.jpg', 80, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Roshni', 'Supporting Staff', '', '', '/media/staff/staff_roshni.jpg', 90, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Prasanna', 'Supporting Staff', '', '', '/media/staff/staff_prasanna.jpg', 100, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Geetha', 'Supporting Staff', '', '', '/media/staff/staff_geetha.jpg', 110, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Ramya', 'Supporting Staff', '', '', '/media/staff/staff_ramya.jpg', 120, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Sareela', 'Supporting Staff', '', '', '/media/staff/staff_sareela.jpg', 130, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Farsana', 'Supporting Staff', '', '', '/media/staff/staff_farsana.jpg', 140, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Rajitha', 'Supporting Staff', '', '', '/media/staff/staff_rajitha.jpg', 150, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Priya', 'Supporting Staff', '', '', '/media/staff/staff_priya.jpg', 160, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Sreedevi', 'Supporting Staff', '', '', '/media/staff/staff_sreedevi.jpg', 170, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Chithra', 'Supporting Staff', '', '', '/media/staff/staff_chithra.jpg', 180, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Supporting Staff', 'Jaseela', 'Supporting Staff', '', '', '/media/staff/staff_jaseela.jpg', 190, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Sameer', 'Driver', '', '', '/media/staff/staff_sameer.jpg', 200, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Rafeek', 'Driver', '', '', '/media/staff/staff_rafeek.jpg', 210, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Saju', 'Driver', '', '', '/media/staff/staff_saju.jpg', 220, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Jaleel', 'Driver', '', '', '/media/staff/staff_jaleel.jpg', 230, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Ibrahim', 'Driver', '', '', '/media/staff/staff_ibrahim.jpg', 240, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Sanoop', 'Driver', '', '', '/media/staff/staff_sanoop.jpg', 250, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Faisal A', 'Driver', '', '', '/media/staff/staff_faisal_a.jpg', 260, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Drivers', 'Faisal V', 'Driver', '', '', '/media/staff/staff_faisal_v.jpg', 270, 1
);

INSERT INTO `staff_members`
    (`staff_type`, `section_name`, `full_name`, `designation`, `qualification`, `phone`, `photo_path`, `sort_order`, `is_active`)
VALUES (
    'non-teaching', 'Security', 'Venu', 'Security', '', '', '/media/staff/staff_venu.jpg', 280, 1
);
