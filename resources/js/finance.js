export const categories={revenue:{game_sales:'فروش بازی',advertising:'تبلیغات',in_app:'خرید درون‌برنامه‌ای',licensing:'مجوز بهره‌برداری',other_revenue:'سایر درآمدها'},expense:{production:'تولید',marketing:'بازاریابی',hosting:'زیرساخت',platform_fee:'کارمزد پلتفرم',tax:'مالیات',other_expense:'سایر هزینه‌ها'}};
export const categoryLabel=(kind,category)=>categories[kind]?.[category]||category;
export const exitLabels={submitted:'ثبت شده',under_review:'در حال بررسی',declined:'رد شده',withdrawn:'انصراف داده شده'};
export const entryLabels={draft:'پیش‌نویس',posted:'قطعی آزمایشی',rejected:'رد شده'};
