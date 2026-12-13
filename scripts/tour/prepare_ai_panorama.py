"""Prepare the supplied AI panorama concepts for a sample-room viewer.
The source is an AI approximation, not calibrated photography or a 3-D reconstruction.
The seam/pole adjustment reduces hard boundaries but cannot recover true geometry.
Run only if the source files are available; the resulting JPEGs are included in the ZIP.
"""
from pathlib import Path
from PIL import Image
import numpy as np
import sys

src=Path(sys.argv[1])
dst=Path(sys.argv[2]);dst.mkdir(parents=True,exist_ok=True)
images={}
for key,filename in [('studio-a','a_wide_ultra_high_resolution_2_1_equirectangular.png'),('studio-b','a_single_uninterrupted_full_sphere_equirectangul.png')]:
    images[key]=Image.open(src/filename).convert('RGB')
for suffix,filename,border in [('a','a_single_combined_collage_style_image_showing_four.png',0),('b','a_clean_high_resolution_composite_image_consistin.png',5)]:
    im=Image.open(src/filename).convert('RGB');w,h=im.size;mx,my=w//2,h//2
    boxes=[(0,0,mx-border,my-border),(mx+border,0,w,my-border),(0,my+border,mx-border,h),(mx+border,my+border,w,h)]
    for kind,box in zip(['studio','bungalow','family','villa'],boxes):
        if kind=='studio':continue
        images[f'{kind}-{suffix}']=im.crop(box)
for key,image in images.items():
    # A 2:1 projection is necessary for the existing viewer. Do not use ordinary 2D photos here.
    im=image.resize((2048,1024),Image.Resampling.LANCZOS)
    a=np.asarray(im).astype(np.float32).copy();h,w=a.shape[:2]
    edge=36
    # Pair both sides with a smooth narrow transition. Edges and poles may still have AI artifacts.
    left=a[:,:edge].copy();right=a[:,-edge:][:,::-1].copy();center=(left+right)/2
    for x in range(edge):
        t=(1-x/(edge-1))**2
        a[:,x]=left[:,x]*(1-t)+center[:,x]*t
        a[:,w-1-x]=right[:,x]*(1-t)+center[:,x]*t
    # The equirectangular poles converge; taper only the outermost strips.
    for k in range(10):
        t=(1-k/10)**2
        for y in [k,h-1-k]:
            a[y]=a[y]*(1-t)+a[y].mean(axis=0)*t
    pano=Image.fromarray(np.clip(a,0,255).astype('uint8'))
    pano.save(dst/f'{key}.jpg',quality=91,optimize=True,subsampling=0)
    # Generate 2D perspective images from the same panorama for the gallery.
    tex=np.asarray(pano);cw,ch=900,560
    yy,xx=np.mgrid[0:ch,0:cw];fov=np.deg2rad(64);t=np.tan(fov/2)
    for name,yaw,pitch in [('view',0,0),('detail',-1.02,-0.10),('other',1.02,-0.04)]:
        x=(2*(xx+.5)/cw-1)*t*cw/ch;y=(1-2*(yy+.5)/ch)*t
        y1=y*np.cos(pitch)+np.sin(pitch);z1=-y*np.sin(pitch)+np.cos(pitch)
        x1=x*np.cos(yaw)+z1*np.sin(yaw);z2=-x*np.sin(yaw)+z1*np.cos(yaw)
        u=(np.arctan2(x1,z2)/(2*np.pi)+.5)%1;v=.5-np.arcsin(np.clip(y1/np.sqrt(x1*x1+y1*y1+z2*z2),-1,1))/np.pi
        px=(u*(w-1)).astype(int);py=(v*(h-1)).astype(int)
        Image.fromarray(tex[py,px]).save(dst/f'{key}-{name}.webp',quality=86,method=6)
    print(key,'source',image.size,'->',pano.size)
