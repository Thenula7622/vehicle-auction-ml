import tensorflow as tf
from tensorflow.keras import layers, models
from tensorflow.keras.preprocessing import image_dataset_from_directory
import pathlib

ROOT = pathlib.Path(__file__).resolve().parent
DATA = ROOT / "dataset"
BATCH = 32
IMG_SIZE = (224,224)

train_ds = image_dataset_from_directory(
    DATA, validation_split=0.2, subset="training", seed=123,
    image_size=IMG_SIZE, batch_size=BATCH
)
val_ds = image_dataset_from_directory(
    DATA, validation_split=0.2, subset="validation", seed=123,
    image_size=IMG_SIZE, batch_size=BATCH
)

AUTOTUNE = tf.data.AUTOTUNE
train_ds = train_ds.prefetch(AUTOTUNE)
val_ds = val_ds.prefetch(AUTOTUNE)

model = models.Sequential([
    layers.Rescaling(1./255, input_shape=(IMG_SIZE[0], IMG_SIZE[1], 3)),
    layers.Conv2D(32,3,activation='relu'), layers.MaxPooling2D(),
    layers.Conv2D(64,3,activation='relu'), layers.MaxPooling2D(),
    layers.Conv2D(128,3,activation='relu'), layers.MaxPooling2D(),
    layers.Flatten(), layers.Dense(128,activation='relu'),
    layers.Dense(1, activation='sigmoid')
])

model.compile(optimizer='adam', loss='binary_crossentropy', metrics=['accuracy'])
model.fit(train_ds, validation_data=val_ds, epochs=10)

ROOT.joinpath("models").mkdir(exist_ok=True)
model.save(ROOT / "models" / "damage_model.h5")
print("Saved to models/damage_model.h5")
