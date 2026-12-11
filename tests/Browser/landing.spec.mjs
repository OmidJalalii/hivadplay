import {test,expect} from '@playwright/test';
test('public landing renders without horizontal overflow and links to member login',async({page},info)=>{
 const errors=[];page.on('pageerror',e=>errors.push(e.message));
 for(const width of [1440,390,360]){
  await page.setViewportSize({width,height:900});await page.goto('/');
  await expect(page.getByRole('heading',{level:1})).toContainText('در خلقش سهیم باش');
  await expect(page.locator('.lp-hero-art img')).toBeVisible();
  await expect(page.locator('.lp-hero-art img')).toHaveAttribute('src','/play-art/hivad.webp');
  await expect.poll(()=>page.locator('.lp-hero-art img').evaluate(img=>img.complete&&img.naturalWidth===900)).toBe(true);
  await expect(page.locator('.islands .lp-step')).toHaveCount(3);
  await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2)).toBe(true);
  await info.attach('landing-'+width,{body:await page.screenshot({fullPage:true}),contentType:'image/png'});
 }
 await page.locator('.lp-header').getByRole('link',{name:/ورود اعضا/}).click();
 await expect(page).toHaveURL(/\/login$/);await expect(page.locator('#mobile')).toBeVisible();expect(errors).toEqual([]);
});
test('interest form records explicit consent and selected path (mock response)',async({page})=>{
 let submitted=null;await page.route('**/api/v1/public/interest',async route=>{submitted=route.request().postDataJSON();await route.fulfill({status:201,json:{message:'درخواست نمایشی ثبت شد. این درخواست عضویت یا خرید نیست.'}});});
 await page.goto('/');await page.getByRole('link',{name:'مشاوره رایگان آموزش ←'}).click();
 await expect(page.locator('#interest-path')).toHaveText('درخواست آشنایی با آموزش');
 await page.locator('#interest-mobile').fill('09129999999');
 await page.locator('#interest-form button').click();expect(submitted).toBeNull();
 await page.locator('#interest-form input[type=checkbox]').check();await page.locator('#interest-form button').click();
 await expect(page.locator('#interest-status')).toContainText('درخواست نمایشی ثبت شد');
 expect(submitted).toEqual({mobile:'09129999999',interest:'learning',consent:true});
});

test('landing respects reduced motion and reveals sections on scroll',async({page})=>{
 await page.emulateMedia({reducedMotion:'reduce'});await page.goto('/');
 await expect(page.locator('.lp-art-main')).toHaveCSS('animation-name','none');
 await page.locator('#journey').scrollIntoViewIfNeeded();await expect(page.locator('#journey h2')).toBeVisible();
 await page.emulateMedia({reducedMotion:'no-preference'});await page.reload();
 await page.locator('#journey .lp-step').first().scrollIntoViewIfNeeded();await expect(page.locator('#journey .lp-step').first()).toHaveClass(/hp-revealed/);
});
test('genre explorer explains player appeal without exposing voting controls',async({page})=>{
 await page.goto('/');
 for(const [world,description] of [['light','معماهای کوتاه'],['ludo','رقابت با دوستان'],['island','حس کشف']]){
  await page.locator('[data-world="'+world+'"]').click();
  await expect(page.locator('[data-world][aria-pressed=true]')).toHaveCount(1);
  await expect(page.locator('#vote-effect')).toContainText(description);
  await expect(page.locator('#challenge a')).toHaveAttribute('href','#membership');
 }
 await expect(page.locator('main')).not.toContainText(/رأی|رأی‌گیری/);
});
test('map and membership selection change the visible scene and request',async({page})=>{
 await page.goto('/');
 await page.getByRole('button',{name:/کشف فرصت‌ها/}).click();
 await expect(page.locator('#checkpoint')).toContainText('فرصت‌های مختلف');
 await page.locator('#checkpoint button').click();
 await expect(page.locator('.lp-step').last()).toHaveAttribute('aria-pressed','true');
 await page.locator('#checkpoint button').click();
 await expect(page).toHaveURL(/#membership$/);
 await page.locator('.path-picker summary').nth(1).click();
 await expect(page.locator('.path-scene img:visible')).toHaveAttribute('src','/play-art/race.webp');
 await page.locator('.path-picker [data-interest=community]').click();
 await expect(page.locator('#interest-path')).toContainText('عضویت');
});

test('early membership section explains the credit and selects consultation',async({page})=>{
 await page.setViewportSize({width:320,height:800});
 await page.goto('/');
 await expect(page.locator('.lp-offer')).toContainText('۵ میلیون تومان');
 await expect(page.locator('.lp-hero')).not.toContainText('۵ میلیون');
 await expect(page.locator('#examples')).toContainText('اعتبار هدیه');
 await expect(page.locator('#journey')).toContainText('کافه‌بازار');
 await page.locator('.lp-offer a').click();
 await expect(page.locator('#interest-path')).toContainText('عضویت');
 expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
});

test('studio portfolio preserves project filters and carousel navigation', async ({page}) => {
 await page.emulateMedia({reducedMotion:'reduce'});
 await page.setViewportSize({width:390,height:844});
 await page.route(/https:\/\/(?:hivadit\.com|omidjalali\.ir)\/wp-content\//, route => route.abort());
 await page.goto('/');
 const portfolio = page.locator('#portfolio');
 await expect(portfolio.locator('.pk.act h4')).toHaveText('فتح المبین');
 await portfolio.getByRole('button',{name:'بعدی'}).click();
 await expect(portfolio.locator('.pk.act h4')).toHaveText('طریق القدس');
 const industrial = portfolio.getByRole('button',{name:'VR / AR صنعتی'});
 await industrial.click();
 await expect(industrial).toHaveAttribute('aria-pressed','true');
 await expect(portfolio.locator('.pk.act')).toHaveAttribute('data-c','ent');
 await portfolio.locator('#fan').press('ArrowLeft');
 await expect(portfolio.locator('#fcur')).toHaveText('2');
 await expect(portfolio.getByRole('link')).toHaveAttribute('href','https://hivad-studio.ir/#portfolio');
});
